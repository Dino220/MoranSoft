<?php

namespace App\Services;

use App\Models\Cotizacion;
use App\Models\OrdenServicio;
use App\Models\Pago;
use Carbon\CarbonInterface;

/**
 * Comparativo de reparaciones: cotizado vs aprobado vs realizado vs cobrado.
 * Las cotizaciones se filtran por fecha de creación, las órdenes por fecha de entrega
 * y los pagos por fecha de pago.
 */
class ReporteReparaciones
{
    /**
     * @return array<string, float|int>
     */
    public function resumen(?int $sucursalId = null, ?CarbonInterface $desde = null, ?CarbonInterface $hasta = null): array
    {
        $cotizaciones = Cotizacion::query()
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->when($desde, fn ($q) => $q->whereDate('created_at', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('created_at', '<=', $hasta));

        $emitidas = (clone $cotizaciones)->whereIn('estado', Cotizacion::EMITIDAS);
        $aprobadas = (clone $cotizaciones)->whereIn('estado', Cotizacion::APROBADAS);

        $entregadas = OrdenServicio::query()
            ->where('estado', OrdenServicio::ESTADO_ENTREGADO)
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->when($desde, fn ($q) => $q->whereDate('fecha_entrega', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('fecha_entrega', '<=', $hasta));

        $idsEntregadas = (clone $entregadas)->pluck('id');

        $cobrado = Pago::query()
            ->where('anulado', false)
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta))
            ->when($sucursalId, fn ($q) => $q->whereIn('orden_servicio_id',
                OrdenServicio::query()->where('sucursal_id', $sucursalId)->select('id')))
            ->sum('monto');

        $cobradoDeEntregadas = Pago::query()
            ->where('anulado', false)
            ->whereIn('orden_servicio_id', $idsEntregadas)
            ->sum('monto');

        $montoEmitido = (float) (clone $emitidas)->sum('total');
        $montoAprobado = (float) (clone $aprobadas)->sum('total');
        $montoRealizado = (float) (clone $entregadas)->sum('total');

        return [
            'cotizaciones_emitidas' => (clone $emitidas)->count(),
            'monto_cotizado' => round($montoEmitido, 2),
            'cotizaciones_aprobadas' => (clone $aprobadas)->count(),
            'monto_aprobado' => round($montoAprobado, 2),
            'tasa_aprobacion' => $montoEmitido > 0 ? round($montoAprobado / $montoEmitido * 100, 2) : 0.0,
            'ordenes_entregadas' => $idsEntregadas->count(),
            'monto_realizado' => round($montoRealizado, 2),
            'monto_cobrado' => round((float) $cobrado, 2),
            'saldo_pendiente' => round($montoRealizado - (float) $cobradoDeEntregadas, 2),
        ];
    }
}
