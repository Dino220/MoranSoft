<?php

namespace App\Services;

use App\Models\OrdenServicio;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Rentabilidad de las reparaciones entregadas: lo cobrado (sin IVA) contra el costo real de repuestos
 * e insumos (según el lote de donde salió cada uno) y la mano de obra de las sesiones de trabajo.
 * Las órdenes se filtran por fecha de entrega.
 */
class ReporteRentabilidad
{
    /**
     * Rentabilidad de una orden.
     *
     * @return array{numero: string, ingresos: float, costo_repuestos: float, costo_mano_obra: float, horas_trabajadas: float, costo_total: float, utilidad: float, margen_porcentaje: ?float}
     */
    public function deOrden(OrdenServicio $orden): array
    {
        $ingresos = round((float) OrdenServicio::withoutGlobalScopes()->whereKey($orden->id)->value('subtotal'), 2);
        $costoRepuestos = app(TrazabilidadRepuestos::class)->costoTotal($orden);
        $costoManoObra = $orden->costoManoObra();
        $costoTotal = round($costoRepuestos + $costoManoObra, 2);
        $utilidad = round($ingresos - $costoTotal, 2);

        return [
            'numero' => $orden->numero,
            'ingresos' => $ingresos,
            'costo_repuestos' => $costoRepuestos,
            'costo_mano_obra' => $costoManoObra,
            'horas_trabajadas' => $orden->horasTrabajadas(),
            'costo_total' => $costoTotal,
            'utilidad' => $utilidad,
            'margen_porcentaje' => $ingresos > 0 ? round($utilidad / $ingresos * 100, 2) : null,
        ];
    }

    /**
     * Una fila por orden entregada, con las de menor utilidad primero (para detectar pérdidas).
     *
     * @return Collection<int, array{numero: string, ingresos: float, costo_repuestos: float, costo_mano_obra: float, horas_trabajadas: float, costo_total: float, utilidad: float, margen_porcentaje: ?float}>
     */
    public function detalle(?int $sucursalId = null, ?CarbonInterface $desde = null, ?CarbonInterface $hasta = null): Collection
    {
        return OrdenServicio::query()
            ->where('estado', OrdenServicio::ESTADO_ENTREGADO)
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->when($desde, fn ($q) => $q->whereDate('fecha_entrega', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('fecha_entrega', '<=', $hasta))
            ->orderBy('id')
            ->get()
            ->map(fn (OrdenServicio $orden) => $this->deOrden($orden))
            ->sortBy('utilidad')
            ->values();
    }

    /**
     * Totales de las órdenes entregadas.
     *
     * @return array{ordenes: int, ingresos: float, costo_repuestos: float, costo_mano_obra: float, costo_total: float, utilidad: float, margen_porcentaje: ?float}
     */
    public function resumen(?int $sucursalId = null, ?CarbonInterface $desde = null, ?CarbonInterface $hasta = null): array
    {
        $filas = $this->detalle($sucursalId, $desde, $hasta);

        $ingresos = round((float) $filas->sum('ingresos'), 2);
        $utilidad = round((float) $filas->sum('utilidad'), 2);

        return [
            'ordenes' => $filas->count(),
            'ingresos' => $ingresos,
            'costo_repuestos' => round((float) $filas->sum('costo_repuestos'), 2),
            'costo_mano_obra' => round((float) $filas->sum('costo_mano_obra'), 2),
            'costo_total' => round((float) $filas->sum('costo_total'), 2),
            'utilidad' => $utilidad,
            'margen_porcentaje' => $ingresos > 0 ? round($utilidad / $ingresos * 100, 2) : null,
        ];
    }
}
