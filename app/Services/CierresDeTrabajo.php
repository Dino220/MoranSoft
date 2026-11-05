<?php

namespace App\Services;

use App\Models\OrdenDetalleLote;
use App\Models\OrdenServicio;
use App\Models\SesionTrabajo;
use Illuminate\Support\Collection;

/**
 * Compara, por orden entregada, lo cotizado con lo cobrado al cerrar y con lo que costó hacer el trabajo.
 */
class CierresDeTrabajo
{
    /**
     * @param  Collection<int, OrdenServicio>  $ordenes  Órdenes con su cotización cargada.
     * @return Collection<int, array{orden: OrdenServicio, cotizado: float, final: float, costo: float, repuestos: float, mano_obra: float}>
     */
    public function comparar(Collection $ordenes, int $tallerId): Collection
    {
        if ($ordenes->isEmpty()) {
            return collect();
        }

        $costos = $this->costoPorOrden($ordenes, $tallerId);

        return $ordenes->map(function (OrdenServicio $orden) use ($costos) {
            $rep = $costos[$orden->id]['repuestos'];
            $mo = $costos[$orden->id]['mano_obra'];

            return [
                'orden' => $orden,
                'cotizado' => round((float) $orden->cotizacion->total, 2),
                'final' => round((float) $orden->total, 2),
                'costo' => round($rep + $mo, 2),
                'repuestos' => $rep,
                'mano_obra' => $mo,
            ];
        })->values();
    }

    /**
     * Costo real de cada orden: repuestos e insumos despachados (al costo de su lote) y mano de obra de las sesiones cerradas.
     *
     * @param  Collection<int, OrdenServicio>  $ordenes
     * @return array<int, array{repuestos: float, mano_obra: float}>
     */
    public function costoPorOrden(Collection $ordenes, int $tallerId): array
    {
        $ids = $ordenes->pluck('id')->all();

        if ($ids === []) {
            return [];
        }

        $repuestos = OrdenDetalleLote::withoutGlobalScopes()
            ->join('orden_detalles', 'orden_detalles.id', '=', 'orden_detalle_lotes.orden_detalle_id')
            ->where('orden_detalle_lotes.taller_id', $tallerId)
            ->whereNull('orden_detalles.deleted_at')
            ->whereIn('orden_detalles.orden_servicio_id', $ids)
            ->selectRaw('orden_detalles.orden_servicio_id as orden_id, sum(orden_detalle_lotes.cantidad * orden_detalle_lotes.costo_unitario) as costo')
            ->groupBy('orden_detalles.orden_servicio_id')
            ->pluck('costo', 'orden_id');

        $manoObra = SesionTrabajo::withoutGlobalScopes()
            ->where('taller_id', $tallerId)
            ->whereIn('orden_servicio_id', $ids)
            ->whereNotNull('fin')
            ->selectRaw('orden_servicio_id, sum(costo_mano_obra) as costo')
            ->groupBy('orden_servicio_id')
            ->pluck('costo', 'orden_servicio_id');

        $resultado = [];

        foreach ($ids as $id) {
            $resultado[$id] = [
                'repuestos' => round((float) ($repuestos[$id] ?? 0), 2),
                'mano_obra' => round((float) ($manoObra[$id] ?? 0), 2),
            ];
        }

        return $resultado;
    }
}
