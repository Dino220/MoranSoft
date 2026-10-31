<?php

namespace App\Http\Controllers;

use App\Models\Cotizacion;
use App\Models\InventarioSucursal;
use App\Models\OrdenDetalleLote;
use App\Models\OrdenServicio;
use App\Models\Pago;
use App\Models\SesionTrabajo;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $usuario = auth()->user();

        $porEstado = OrdenServicio::query()
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $cierres = $this->cierres((int) $usuario->taller_id);

        return view('dashboard', [
            'porEstado' => $porEstado,
            'activas' => $porEstado->except([OrdenServicio::ESTADO_ENTREGADO, OrdenServicio::ESTADO_CANCELADO])->sum(),
            'recientes' => OrdenServicio::with(['cliente', 'equipo.modelo.marca'])->latest('id')->limit(8)->get(),
            'cotizacionesBorrador' => Cotizacion::where('estado', Cotizacion::BORRADOR)->count(),
            'cotizacionesPorAutorizar' => Cotizacion::where('estado', Cotizacion::BORRADOR)
                ->where('requiere_autorizacion', true)
                ->whereNull('autorizada_por_usuario_id')
                ->count(),
            'cierres' => $cierres,
            'resumen' => $this->resumen($cierres),
            'semanas' => $this->ingresosPorSemana(),
            'carga' => $this->cargaPorTecnico(),
            'aprobacion' => $this->aprobacion(),
            'stockBajo' => $usuario->tienePermiso('inventario.ver')
                ? InventarioSucursal::whereColumn('stock', '<=', 'stock_minimo')->count()
                : null,
        ]);
    }

    /**
     * Últimos trabajos entregados que nacieron de una cotización: lo cotizado frente a lo cobrado y a lo que costó.
     *
     * @return Collection<int, array{orden: OrdenServicio, cotizado: float, final: float, costo: float}>
     */
    private function cierres(int $tallerId): Collection
    {
        $ordenes = OrdenServicio::query()
            ->where('estado', OrdenServicio::ESTADO_ENTREGADO)
            ->whereHas('cotizacion')
            ->with('cotizacion')
            ->latest('id')
            ->limit(8)
            ->get()
            ->reverse()
            ->values();

        if ($ordenes->isEmpty()) {
            return collect();
        }

        $ids = $ordenes->pluck('id')->all();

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

        return $ordenes->map(fn (OrdenServicio $orden) => [
            'orden' => $orden,
            'cotizado' => round((float) $orden->cotizacion->total, 2),
            'final' => round((float) $orden->total, 2),
            'costo' => round((float) ($repuestos[$orden->id] ?? 0) + (float) ($manoObra[$orden->id] ?? 0), 2),
        ]);
    }

    /**
     * @param  Collection<int, array{cotizado: float, final: float, costo: float}>  $cierres
     * @return array<string, float|int|null>
     */
    private function resumen(Collection $cierres): array
    {
        $n = $cierres->count();
        $cotizado = round((float) $cierres->sum('cotizado'), 2);
        $final = round((float) $cierres->sum('final'), 2);
        $costo = round((float) $cierres->sum('costo'), 2);
        $dentro = $cierres->filter(fn (array $c) => $c['final'] <= $c['cotizado'] + 0.01)->count();

        return [
            'trabajos' => $n,
            'cotizado' => $cotizado,
            'final' => $final,
            'costo' => $costo,
            'margen' => round($final - $costo, 2),
            'desvio' => round($final - $cotizado, 2),
            'dentro' => $dentro,
            'porcentaje_dentro' => $n > 0 ? (int) round($dentro / $n * 100) : null,
            'maximo' => max(1.0, (float) ($cierres->flatMap(fn (array $c) => [$c['cotizado'], $c['final'], $c['costo']])->max() ?? 1)),
        ];
    }

    /**
     * Cobros de las últimas seis semanas (lunes a domingo).
     *
     * @return array{items: list<array{etiqueta: string, total: float}>, mes: float, maximo: float}
     */
    private function ingresosPorSemana(): array
    {
        $desde = now()->startOfWeek()->subWeeks(5);

        $pagos = Pago::query()
            ->where('anulado', false)
            ->where('fecha', '>=', $desde)
            ->get(['monto', 'fecha']);

        $items = [];
        for ($i = 0; $i < 6; $i++) {
            $inicio = $desde->copy()->addWeeks($i);
            $fin = $inicio->copy()->endOfWeek();
            $items[] = [
                'etiqueta' => $inicio->format('d/m'),
                'total' => round((float) $pagos->filter(fn ($p) => Carbon::parse($p->fecha)->between($inicio, $fin))->sum('monto'), 2),
            ];
        }

        $mes = round((float) Pago::query()
            ->where('anulado', false)
            ->whereBetween('fecha', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('monto'), 2);

        return ['items' => $items, 'mes' => $mes, 'maximo' => max(1.0, (float) collect($items)->max('total'))];
    }

    /**
     * Órdenes activas por técnico.
     *
     * @return Collection<int, array{nombre: string, total: int}>
     */
    private function cargaPorTecnico(): Collection
    {
        $conteo = OrdenServicio::query()
            ->whereNotNull('tecnico_id')
            ->whereNotIn('estado', [OrdenServicio::ESTADO_ENTREGADO, OrdenServicio::ESTADO_CANCELADO])
            ->selectRaw('tecnico_id, count(*) as total')
            ->groupBy('tecnico_id')
            ->pluck('total', 'tecnico_id');

        if ($conteo->isEmpty()) {
            return collect();
        }

        return Usuario::query()->whereIn('id', $conteo->keys())->get(['id', 'nombres', 'apellidos'])
            ->map(fn (Usuario $u) => ['nombre' => trim($u->nombres.' '.$u->apellidos), 'total' => (int) $conteo[$u->id]])
            ->sortByDesc('total')
            ->values();
    }

    /**
     * Cotizaciones respondidas por el cliente y cuántas aceptó.
     *
     * @return array{emitidas: int, aceptadas: int, tasa: int|null, pendientes: int}
     */
    private function aprobacion(): array
    {
        $porEstado = Cotizacion::query()->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');

        $aceptadas = (int) ($porEstado[Cotizacion::APROBADA] ?? 0) + (int) ($porEstado[Cotizacion::CONVERTIDA] ?? 0);
        $respondidas = $aceptadas + (int) ($porEstado[Cotizacion::RECHAZADA] ?? 0);

        return [
            'emitidas' => $respondidas,
            'aceptadas' => $aceptadas,
            'tasa' => $respondidas > 0 ? (int) round($aceptadas / $respondidas * 100) : null,
            'pendientes' => (int) ($porEstado[Cotizacion::ENVIADA] ?? 0),
        ];
    }
}
