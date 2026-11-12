<?php

namespace App\Services;

use App\Models\InventarioLote;
use App\Models\InventarioSucursal;
use App\Models\MovimientoInventario;
use App\Models\OrdenDetalle;
use App\Models\OrdenDetalleLote;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Sucursal;
use App\Models\TransferenciaInventario;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Operaciones de inventario. Cada una corre en una transacción con bloqueo de filas,
 * para que dos técnicos no usen la misma pieza al mismo tiempo.
 */
class Inventario
{
    /**
     * Registra una entrada por compra: crea un lote con su costo y suma al stock.
     */
    public function registrarEntrada(
        Sucursal $sucursal,
        Producto $producto,
        float $cantidad,
        float $costoUnitario,
        ?Proveedor $proveedor,
        ?string $referencia,
        Usuario $usuario,
        ?string $motivo = null,
        ?int $compraDetalleId = null,
        string $referenciaTipo = 'compra',
    ): InventarioLote {
        if ($cantidad <= 0) {
            throw new DomainException('La cantidad de entrada debe ser mayor que cero.');
        }

        return DB::transaction(function () use ($sucursal, $producto, $cantidad, $costoUnitario, $proveedor, $referencia, $usuario, $motivo, $compraDetalleId, $referenciaTipo) {
            $registro = $this->registroSucursal($sucursal, $producto);

            $lote = InventarioLote::create([
                'taller_id' => $sucursal->taller_id,
                'sucursal_id' => $sucursal->id,
                'producto_id' => $producto->id,
                'proveedor_id' => $proveedor?->id,
                'compra_detalle_id' => $compraDetalleId,
                'referencia_compra' => $referencia,
                'costo_unitario' => $costoUnitario,
                'cantidad_inicial' => $cantidad,
                'cantidad_disponible' => $cantidad,
                'fecha_ingreso' => now(),
            ]);

            $saldo = (float) $registro->stock + $cantidad;
            $registro->update(['stock' => $saldo]);

            MovimientoInventario::create([
                'taller_id' => $sucursal->taller_id,
                'sucursal_id' => $sucursal->id,
                'producto_id' => $producto->id,
                'lote_id' => $lote->id,
                'tipo' => 'entrada',
                'cantidad' => $cantidad,
                'saldo_resultante' => $saldo,
                'costo_unitario' => $costoUnitario,
                'referencia_tipo' => $referenciaTipo,
                'motivo' => $motivo,
                'usuario_id' => $usuario->id,
                'fecha' => now(),
            ]);

            return $lote;
        });
    }

    /**
     * Repuestos que se recuperan de un equipo abandonado (no retirado por el cliente).
     * No se compraron, así que entran a un costo simbólico de $0.01 para no dejar el costo en cero.
     */
    public function registrarAbandono(Sucursal $sucursal, Producto $producto, float $cantidad, Usuario $usuario, string $motivo): InventarioLote
    {
        if (trim($motivo) === '') {
            throw new DomainException('Indique de qué equipo abandonado salen los repuestos.');
        }

        return $this->registrarEntrada($sucursal, $producto, $cantidad, 0.01, null, 'ABANDONO', $usuario, $motivo, null, 'abandono');
    }

    /**
     * Descuenta el repuesto de una línea de orden usando primero los lotes más antiguos (FIFO).
     * Deja registro de cada lote usado, con su costo. Devuelve el costo total de lo usado.
     *
     * @throws DomainException
     */
    public function despacharRepuesto(OrdenDetalle $detalle, Usuario $usuario): float
    {
        if ($detalle->producto_id === null) {
            throw new DomainException('La línea no tiene un repuesto asociado.');
        }

        $sucursal = Sucursal::withoutGlobalScopes()->findOrFail($detalle->orden->sucursal_id);
        $producto = Producto::withoutGlobalScopes()->findOrFail($detalle->producto_id);
        $cantidad = (float) $detalle->cantidad;

        return DB::transaction(function () use ($detalle, $usuario, $sucursal, $producto, $cantidad) {
            $registro = $this->registroSucursal($sucursal, $producto);

            if ((float) $registro->stock < $cantidad) {
                throw new DomainException("Stock insuficiente de {$producto->nombre}.");
            }

            $lotes = InventarioLote::withoutGlobalScopes()
                ->where('sucursal_id', $sucursal->id)
                ->where('producto_id', $producto->id)
                ->where('cantidad_disponible', '>', 0)
                ->orderBy('fecha_ingreso')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $pendiente = $cantidad;
            $saldo = (float) $registro->stock;
            $costoTotal = 0.0;

            foreach ($lotes as $lote) {
                if ($pendiente <= 0) {
                    break;
                }

                $tomar = min($pendiente, (float) $lote->cantidad_disponible);

                $lote->update(['cantidad_disponible' => (float) $lote->cantidad_disponible - $tomar]);

                OrdenDetalleLote::create([
                    'taller_id' => $detalle->taller_id,
                    'orden_detalle_id' => $detalle->id,
                    'lote_id' => $lote->id,
                    'cantidad' => $tomar,
                    'costo_unitario' => $lote->costo_unitario,
                ]);

                $saldo -= $tomar;
                $costoTotal += $tomar * (float) $lote->costo_unitario;
                $pendiente -= $tomar;

                MovimientoInventario::create([
                    'taller_id' => $sucursal->taller_id,
                    'sucursal_id' => $sucursal->id,
                    'producto_id' => $producto->id,
                    'lote_id' => $lote->id,
                    'tipo' => 'salida',
                    'cantidad' => $tomar,
                    'saldo_resultante' => $saldo,
                    'costo_unitario' => $lote->costo_unitario,
                    'referencia_tipo' => 'orden_detalle',
                    'referencia_id' => $detalle->id,
                    'usuario_id' => $usuario->id,
                    'fecha' => now(),
                ]);
            }

            $registro->update(['stock' => $saldo]);

            return round($costoTotal, 4);
        });
    }

    /**
     * Traslada producto de una sucursal a otra del mismo taller. Sale del origen por FIFO y
     * entra al destino conservando costo, proveedor, compra de origen y antigüedad de cada lote.
     *
     * @throws DomainException
     */
    public function transferir(
        Sucursal $origen,
        Sucursal $destino,
        Producto $producto,
        float $cantidad,
        Usuario $usuario,
        ?string $motivo = null,
    ): TransferenciaInventario {
        if ($cantidad <= 0) {
            throw new DomainException('La cantidad a transferir debe ser mayor que cero.');
        }

        if ($origen->id === $destino->id) {
            throw new DomainException('La sucursal de origen y la de destino deben ser distintas.');
        }

        if ($origen->taller_id !== $destino->taller_id) {
            throw new DomainException('Solo se puede transferir entre sucursales del mismo taller.');
        }

        return DB::transaction(function () use ($origen, $destino, $producto, $cantidad, $usuario, $motivo) {
            // Se bloquea siempre en el mismo orden para que dos transferencias opuestas no se traben entre sí.
            $primera = $origen->id < $destino->id ? $origen : $destino;
            $segunda = $origen->id < $destino->id ? $destino : $origen;
            $registroPrimera = $this->registroSucursal($primera, $producto);
            $registroSegunda = $this->registroSucursal($segunda, $producto);

            $registroOrigen = $origen->id === $primera->id ? $registroPrimera : $registroSegunda;
            $registroDestino = $origen->id === $primera->id ? $registroSegunda : $registroPrimera;

            if ((float) $registroOrigen->stock < $cantidad) {
                throw new DomainException("Stock insuficiente de {$producto->nombre} en la sucursal {$origen->codigo}.");
            }

            $tomados = $this->consumirLotes($origen, $producto, $cantidad);

            $transferencia = TransferenciaInventario::create([
                'taller_id' => $origen->taller_id,
                'sucursal_origen_id' => $origen->id,
                'sucursal_destino_id' => $destino->id,
                'producto_id' => $producto->id,
                'cantidad' => $cantidad,
                'motivo' => $motivo,
                'usuario_id' => $usuario->id,
                'fecha' => now(),
            ]);

            $saldoOrigen = (float) $registroOrigen->stock;
            $saldoDestino = (float) $registroDestino->stock;

            foreach ($tomados as $tomado) {
                /** @var InventarioLote $lote */
                $lote = $tomado['lote'];
                $tomar = $tomado['cantidad'];

                $saldoOrigen -= $tomar;
                $saldoDestino += $tomar;

                $loteDestino = InventarioLote::create([
                    'taller_id' => $origen->taller_id,
                    'sucursal_id' => $destino->id,
                    'producto_id' => $producto->id,
                    'proveedor_id' => $lote->proveedor_id,
                    'compra_detalle_id' => $lote->compra_detalle_id,
                    'referencia_compra' => $lote->referencia_compra,
                    'costo_unitario' => $lote->costo_unitario,
                    'cantidad_inicial' => $tomar,
                    'cantidad_disponible' => $tomar,
                    'fecha_ingreso' => $lote->fecha_ingreso,
                ]);

                MovimientoInventario::create([
                    'taller_id' => $origen->taller_id,
                    'sucursal_id' => $origen->id,
                    'producto_id' => $producto->id,
                    'lote_id' => $lote->id,
                    'tipo' => 'salida',
                    'cantidad' => $tomar,
                    'saldo_resultante' => $saldoOrigen,
                    'costo_unitario' => $lote->costo_unitario,
                    'referencia_tipo' => 'transferencia',
                    'referencia_id' => $transferencia->id,
                    'motivo' => $motivo,
                    'usuario_id' => $usuario->id,
                    'fecha' => now(),
                ]);

                MovimientoInventario::create([
                    'taller_id' => $origen->taller_id,
                    'sucursal_id' => $destino->id,
                    'producto_id' => $producto->id,
                    'lote_id' => $loteDestino->id,
                    'tipo' => 'entrada',
                    'cantidad' => $tomar,
                    'saldo_resultante' => $saldoDestino,
                    'costo_unitario' => $lote->costo_unitario,
                    'referencia_tipo' => 'transferencia',
                    'referencia_id' => $transferencia->id,
                    'motivo' => $motivo,
                    'usuario_id' => $usuario->id,
                    'fecha' => now(),
                ]);
            }

            $registroOrigen->update(['stock' => $saldoOrigen]);
            $registroDestino->update(['stock' => $saldoDestino]);

            return $transferencia;
        });
    }

    /**
     * Ajusta el stock de una sucursal al valor contado físicamente. Exige motivo y deja el rastro en el kardex.
     * Si sobra producto crea un lote (con el costo indicado o el de la última compra); si falta, descuenta por FIFO.
     * Devuelve la diferencia aplicada (positiva si se sumó, negativa si se restó).
     *
     * @throws DomainException
     */
    public function ajustar(
        Sucursal $sucursal,
        Producto $producto,
        float $cantidadReal,
        Usuario $usuario,
        string $motivo,
        ?float $costoUnitario = null,
    ): float {
        if ($cantidadReal < 0) {
            throw new DomainException('La cantidad real no puede ser negativa.');
        }

        if (trim($motivo) === '') {
            throw new DomainException('El ajuste necesita un motivo.');
        }

        return DB::transaction(function () use ($sucursal, $producto, $cantidadReal, $usuario, $motivo, $costoUnitario) {
            $registro = $this->registroSucursal($sucursal, $producto);
            $diferencia = round($cantidadReal - (float) $registro->stock, 2);

            if ($diferencia === 0.0) {
                return 0.0;
            }

            if ($diferencia > 0) {
                $costo = $costoUnitario ?? $this->ultimoCosto($sucursal, $producto);

                if ($costo === null) {
                    throw new DomainException('Indique el costo unitario para ajustar al alza un producto sin compras previas.');
                }

                $lote = InventarioLote::create([
                    'taller_id' => $sucursal->taller_id,
                    'sucursal_id' => $sucursal->id,
                    'producto_id' => $producto->id,
                    'referencia_compra' => 'AJUSTE',
                    'costo_unitario' => $costo,
                    'cantidad_inicial' => $diferencia,
                    'cantidad_disponible' => $diferencia,
                    'fecha_ingreso' => now(),
                ]);

                MovimientoInventario::create([
                    'taller_id' => $sucursal->taller_id,
                    'sucursal_id' => $sucursal->id,
                    'producto_id' => $producto->id,
                    'lote_id' => $lote->id,
                    'tipo' => 'ajuste',
                    'cantidad' => $diferencia,
                    'saldo_resultante' => $cantidadReal,
                    'costo_unitario' => $costo,
                    'referencia_tipo' => 'ajuste',
                    'motivo' => $motivo,
                    'usuario_id' => $usuario->id,
                    'fecha' => now(),
                ]);
            } else {
                $saldo = (float) $registro->stock;

                foreach ($this->consumirLotes($sucursal, $producto, abs($diferencia)) as $tomado) {
                    /** @var InventarioLote $lote */
                    $lote = $tomado['lote'];
                    $saldo -= $tomado['cantidad'];

                    MovimientoInventario::create([
                        'taller_id' => $sucursal->taller_id,
                        'sucursal_id' => $sucursal->id,
                        'producto_id' => $producto->id,
                        'lote_id' => $lote->id,
                        'tipo' => 'ajuste',
                        'cantidad' => -$tomado['cantidad'],
                        'saldo_resultante' => $saldo,
                        'costo_unitario' => $lote->costo_unitario,
                        'referencia_tipo' => 'ajuste',
                        'motivo' => $motivo,
                        'usuario_id' => $usuario->id,
                        'fecha' => now(),
                    ]);
                }
            }

            $registro->update(['stock' => $cantidadReal]);

            return $diferencia;
        });
    }

    /**
     * Devuelve a bodega parte de lo despachado a una línea de orden. Se repone primero en los lotes más
     * recientes de los que se tomó. La devolución queda como una fila negativa en la trazabilidad (que no se
     * edita) y como movimiento de devolución en el kardex. Si la línea ya no debe llevar esas piezas,
     * después se ajusta su cantidad.
     *
     * @throws DomainException
     */
    public function devolverRepuesto(OrdenDetalle $detalle, float $cantidad, Usuario $usuario, ?string $motivo = null): void
    {
        if ($detalle->producto_id === null) {
            throw new DomainException('La línea no tiene un repuesto asociado.');
        }

        if ($cantidad <= 0) {
            throw new DomainException('La cantidad a devolver debe ser mayor que cero.');
        }

        $sucursal = Sucursal::withoutGlobalScopes()->findOrFail($detalle->orden->sucursal_id);
        $producto = Producto::withoutGlobalScopes()->findOrFail($detalle->producto_id);

        DB::transaction(function () use ($detalle, $cantidad, $usuario, $motivo, $sucursal, $producto) {
            $registro = $this->registroSucursal($sucursal, $producto);

            // Neto por lote: lo tomado menos lo que ya se devolvió.
            $netos = OrdenDetalleLote::withoutGlobalScopes()
                ->where('orden_detalle_id', $detalle->id)
                ->get()
                ->groupBy('lote_id')
                ->map(fn ($filas) => round((float) $filas->sum('cantidad'), 2))
                ->filter(fn (float $neto) => $neto > 0);

            if (round((float) $netos->sum(), 2) < $cantidad) {
                throw new DomainException('No se puede devolver más de lo despachado a esta línea.');
            }

            $lotes = InventarioLote::withoutGlobalScopes()
                ->whereIn('id', $netos->keys()->all())
                ->orderByDesc('fecha_ingreso')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->get();

            $pendiente = $cantidad;
            $saldo = (float) $registro->stock;

            foreach ($lotes as $lote) {
                if ($pendiente <= 0) {
                    break;
                }

                $devolver = min($pendiente, (float) $netos[$lote->id]);

                $lote->update(['cantidad_disponible' => round((float) $lote->cantidad_disponible + $devolver, 2)]);

                OrdenDetalleLote::create([
                    'taller_id' => $detalle->taller_id,
                    'orden_detalle_id' => $detalle->id,
                    'lote_id' => $lote->id,
                    'cantidad' => -$devolver,
                    'costo_unitario' => $lote->costo_unitario,
                ]);

                $saldo += $devolver;

                MovimientoInventario::create([
                    'taller_id' => $sucursal->taller_id,
                    'sucursal_id' => $sucursal->id,
                    'producto_id' => $producto->id,
                    'lote_id' => $lote->id,
                    'tipo' => 'devolucion',
                    'cantidad' => $devolver,
                    'saldo_resultante' => $saldo,
                    'costo_unitario' => $lote->costo_unitario,
                    'referencia_tipo' => 'orden_detalle',
                    'referencia_id' => $detalle->id,
                    'motivo' => $motivo,
                    'usuario_id' => $usuario->id,
                    'fecha' => now(),
                ]);

                $pendiente = round($pendiente - $devolver, 2);
            }

            $registro->update(['stock' => $saldo]);
        });
    }

    /**
     * Descuenta de los lotes más antiguos (FIFO) y devuelve cuánto se tomó de cada uno.
     * Si los lotes no alcanzan para la cantidad pedida, falla y la transacción se revierte.
     *
     * @return array<int, array{lote: InventarioLote, cantidad: float}>
     *
     * @throws DomainException
     */
    private function consumirLotes(Sucursal $sucursal, Producto $producto, float $cantidad): array
    {
        $lotes = InventarioLote::withoutGlobalScopes()
            ->where('sucursal_id', $sucursal->id)
            ->where('producto_id', $producto->id)
            ->where('cantidad_disponible', '>', 0)
            ->orderBy('fecha_ingreso')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $pendiente = $cantidad;
        $tomados = [];

        foreach ($lotes as $lote) {
            if ($pendiente <= 0) {
                break;
            }

            $tomar = min($pendiente, (float) $lote->cantidad_disponible);
            $lote->update(['cantidad_disponible' => round((float) $lote->cantidad_disponible - $tomar, 2)]);

            $tomados[] = ['lote' => $lote, 'cantidad' => $tomar];
            $pendiente = round($pendiente - $tomar, 2);
        }

        if ($pendiente > 0) {
            throw new DomainException("Los lotes de {$producto->nombre} no cubren la cantidad pedida.");
        }

        return $tomados;
    }

    /**
     * Costo del lote más reciente de un producto en una sucursal, o null si nunca se compró.
     */
    public function ultimoCosto(Sucursal $sucursal, Producto $producto): ?float
    {
        $lotes = fn () => InventarioLote::withoutGlobalScopes()
            ->where('sucursal_id', $sucursal->id)
            ->where('producto_id', $producto->id)
            ->orderByDesc('fecha_ingreso')
            ->orderByDesc('id');

        // El costo simbólico de los repuestos recuperados de equipos abandonados no es un costo de compra:
        // solo se usa si el producto nunca se ha comprado.
        $lote = $lotes()->where(fn ($q) => $q->whereNull('referencia_compra')->orWhere('referencia_compra', '!=', 'ABANDONO'))->first() ?? $lotes()->first();

        return $lote === null ? null : (float) $lote->costo_unitario;
    }

    /**
     * Obtiene y bloquea el registro de existencias de un producto en una sucursal.
     */
    private function registroSucursal(Sucursal $sucursal, Producto $producto): InventarioSucursal
    {
        InventarioSucursal::withoutGlobalScopes()->firstOrCreate([
            'sucursal_id' => $sucursal->id,
            'producto_id' => $producto->id,
        ], [
            'taller_id' => $sucursal->taller_id,
            'stock' => 0,
            'stock_minimo' => 0,
        ]);

        return InventarioSucursal::withoutGlobalScopes()
            ->where('sucursal_id', $sucursal->id)
            ->where('producto_id', $producto->id)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
