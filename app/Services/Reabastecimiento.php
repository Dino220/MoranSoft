<?php

namespace App\Services;

use App\Models\InventarioLote;
use App\Models\InventarioSucursal;
use App\Models\Proveedor;
use App\Models\Sucursal;
use App\Models\Taller;
use Illuminate\Support\Collection;

/**
 * Quiebre de inventario: qué falta comprar. Clasifica cada producto en AGOTADO (sin existencias),
 * ALERTA (en o bajo el mínimo) o PRONTO (dentro del margen de aviso sobre el mínimo) y sugiere cuánto
 * pedir para llegar al máximo definido (o al doble del mínimo si no hay máximo), con el último proveedor
 * y el último costo conocidos para estimar el valor del pedido.
 */
class Reabastecimiento
{
    public const AGOTADO = 'agotado';

    public const ALERTA = 'alerta';

    public const PRONTO = 'pronto';

    /**
     * @return Collection<int, array<string, mixed>> ordenado de lo más urgente a lo menos
     */
    public function pendientes(Taller $taller, ?int $sucursalId = null): Collection
    {
        $aviso = (float) (new ParametrosTaller)->obtener($taller, 'reabastecer_aviso_porcentaje') / 100;

        $registros = InventarioSucursal::query()
            ->whereHas('producto', fn ($q) => $q->where('activo', true))
            ->with('producto')
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->where(fn ($q) => $q->where('stock', '<=', 0)->orWhere('stock_minimo', '>', 0))
            ->get();

        $sucursales = Sucursal::query()->pluck('nombre', 'id');
        $ultimos = $this->ultimosLotes($registros);

        return $registros
            ->map(function (InventarioSucursal $r) use ($aviso, $sucursales, $ultimos) {
                $stock = (float) $r->stock;
                $minimo = (float) $r->stock_minimo;
                $estado = $this->estado($stock, $minimo, $aviso);

                if ($estado === null) {
                    return null;
                }

                $objetivo = (float) $r->stock_maximo > 0 ? (float) $r->stock_maximo : max($minimo * 2, 1.0);
                $sugerida = max(0.0, ceil($objetivo - $stock));
                $lote = $ultimos[$r->sucursal_id.'-'.$r->producto_id] ?? null;
                $costo = $lote?->costo_unitario !== null ? (float) $lote->costo_unitario : null;

                return [
                    'registro_id' => $r->id,
                    'sucursal_id' => $r->sucursal_id,
                    'sucursal' => $sucursales[$r->sucursal_id] ?? '—',
                    'producto_id' => $r->producto_id,
                    'codigo' => $r->producto->codigo,
                    'producto' => $r->producto->nombre,
                    'estado' => $estado,
                    'stock' => $stock,
                    'minimo' => $minimo,
                    'objetivo' => $objetivo,
                    'sugerida' => $sugerida,
                    'proveedor_id' => $lote?->proveedor_id,
                    'costo' => $costo,
                    'valor' => $costo === null ? null : round($sugerida * $costo, 2),
                ];
            })
            ->filter()
            ->sortBy(fn (array $f) => [['agotado' => 0, 'alerta' => 1, 'pronto' => 2][$f['estado']], $f['stock'] / max($f['minimo'], 1), $f['producto']])
            ->values();
    }

    /**
     * @return array{agotado: int, alerta: int, pronto: int, valor: float}
     */
    public function resumen(Collection $pendientes): array
    {
        $conteo = $pendientes->countBy('estado');

        return [
            'agotado' => (int) ($conteo[self::AGOTADO] ?? 0),
            'alerta' => (int) ($conteo[self::ALERTA] ?? 0),
            'pronto' => (int) ($conteo[self::PRONTO] ?? 0),
            'valor' => round((float) $pendientes->whereIn('estado', [self::AGOTADO, self::ALERTA])->sum('valor'), 2),
        ];
    }

    /**
     * Agrupa lo pendiente por proveedor para armar pedidos; los productos sin proveedor conocido
     * van al proveedor principal de su sucursal y, si tampoco hay, al grupo "sin proveedor".
     *
     * @return Collection<string, array{proveedor: ?Proveedor, filas: Collection, valor: float}>
     */
    public function porProveedor(Collection $pendientes): Collection
    {
        $proveedores = Proveedor::query()->pluck('nombre', 'id');
        $principales = [];

        return $pendientes
            ->map(function (array $f) use (&$principales) {
                if ($f['proveedor_id'] === null) {
                    $principales[$f['sucursal_id']] ??= Proveedor::principalDe(Sucursal::findOrFail($f['sucursal_id']))?->id;
                    $f['proveedor_id'] = $principales[$f['sucursal_id']];
                }

                return $f;
            })
            ->groupBy(fn (array $f) => $f['proveedor_id'] ?? 0)
            ->map(fn (Collection $filas, $id) => [
                'proveedor' => $id ? ($proveedores[$id] ?? 'Proveedor eliminado') : null,
                'filas' => $filas,
                'valor' => round((float) $filas->sum('valor'), 2),
            ])
            ->sortBy(fn (array $g) => $g['proveedor'] === null ? 1 : 0);
    }

    private function estado(float $stock, float $minimo, float $aviso): ?string
    {
        if ($stock <= 0) {
            return self::AGOTADO;
        }

        if ($stock <= $minimo) {
            return self::ALERTA;
        }

        if ($minimo > 0 && $stock <= $minimo * (1 + $aviso)) {
            return self::PRONTO;
        }

        return null;
    }

    /**
     * Último lote comprado de cada producto por sucursal (para saber proveedor y costo).
     *
     * @param  Collection<int, InventarioSucursal>  $registros
     * @return array<string, InventarioLote>
     */
    private function ultimosLotes(Collection $registros): array
    {
        if ($registros->isEmpty()) {
            return [];
        }

        $lotes = InventarioLote::withoutGlobalScopes()
            ->whereIn('producto_id', $registros->pluck('producto_id')->unique())
            ->whereIn('sucursal_id', $registros->pluck('sucursal_id')->unique())
            ->orderBy('fecha_ingreso')
            ->orderBy('id')
            ->get(['id', 'sucursal_id', 'producto_id', 'proveedor_id', 'costo_unitario']);

        $ultimos = [];
        foreach ($lotes as $lote) {
            $clave = $lote->sucursal_id.'-'.$lote->producto_id;
            $previo = $ultimos[$clave] ?? null;
            // El costo es el del último lote; el proveedor, el último que sí se conoce.
            $lote->proveedor_id ??= $previo?->proveedor_id;
            $ultimos[$clave] = $lote;
        }

        return $ultimos;
    }
}
