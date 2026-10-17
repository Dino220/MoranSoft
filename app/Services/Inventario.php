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
    ): InventarioLote {
        if ($cantidad <= 0) {
            throw new DomainException('La cantidad de entrada debe ser mayor que cero.');
        }

        return DB::transaction(function () use ($sucursal, $producto, $cantidad, $costoUnitario, $proveedor, $referencia, $usuario, $motivo, $compraDetalleId) {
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
                'referencia_tipo' => 'compra',
                'motivo' => $motivo,
                'usuario_id' => $usuario->id,
                'fecha' => now(),
            ]);

            return $lote;
        });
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
