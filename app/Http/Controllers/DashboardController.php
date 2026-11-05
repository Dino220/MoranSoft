<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltraPorSucursal;
use App\Models\AmpliacionOrden;
use App\Models\Cotizacion;
use App\Models\InventarioSucursal;
use App\Models\OrdenServicio;
use App\Models\Pago;
use App\Models\SolicitudInsumo;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\CierresDeTrabajo;
use App\Services\ParametrosTaller;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    use FiltraPorSucursal;

    public function __invoke(Request $request): View
    {
        $usuario = $request->user();
        $sucursalId = $this->sucursalElegida($request);
        $enSucursal = fn ($q) => $q->when($sucursalId, fn ($consulta) => $consulta->where('sucursal_id', $sucursalId));

        $porEstado = OrdenServicio::query()
            ->tap($enSucursal)
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $cierres = $this->cierres((int) $usuario->taller_id, $sucursalId);

        return view('dashboard', [
            'porEstado' => $porEstado,
            'activas' => $porEstado->except([OrdenServicio::ESTADO_ENTREGADO, OrdenServicio::ESTADO_CANCELADO])->sum(),
            'recientes' => OrdenServicio::with(['cliente', 'sucursal', 'equipo.modelo.marca'])->tap($enSucursal)->latest('id')->limit(8)->get(),
            'cotizacionesBorrador' => Cotizacion::where('estado', Cotizacion::BORRADOR)->tap($enSucursal)->count(),
            'cotizacionesPorAutorizar' => Cotizacion::where('estado', Cotizacion::BORRADOR)
                ->tap($enSucursal)
                ->where('requiere_autorizacion', true)
                ->whereNull('autorizada_por_usuario_id')
                ->count(),
            'cierres' => $cierres,
            'resumen' => $this->resumen($cierres),
            'semanas' => $this->ingresosPorSemana($sucursalId),
            'carga' => $this->cargaPorTecnico($sucursalId),
            'aprobacion' => $this->aprobacion($sucursalId),
            'porAprobar' => $usuario->tienePermiso('servicios.gestionar') ? [
                'insumos' => SolicitudInsumo::where('estado', SolicitudInsumo::PENDIENTE)->count(),
                'ampliaciones' => AmpliacionOrden::where('estado', AmpliacionOrden::PENDIENTE)->count(),
            ] : null,
            'sinActualizar' => $usuario->tienePermiso('ordenes.asignar') ? $this->ordenesSinActualizar($usuario->taller_id, $sucursalId) : null,
            'stockBajo' => $usuario->tienePermiso('inventario.ver')
                ? InventarioSucursal::whereColumn('stock', '<=', 'stock_minimo')->tap($enSucursal)->count()
                : null,
            'sucursales' => $this->sucursalesParaFiltro(),
            'sucursalId' => $sucursalId,
        ]);
    }

    /**
     * Órdenes en trabajo cuyo estado no cambia hace más horas de las que el dueño definió.
     *
     * @return array{horas: int, ordenes: Collection<int, OrdenServicio>}
     */
    private function ordenesSinActualizar(int $tallerId, ?int $sucursalId): array
    {
        $horas = (int) app(ParametrosTaller::class)->obtener(Taller::findOrFail($tallerId), 'horas_alerta_orden_sin_cambios');
        $limite = now()->subHours($horas);

        $ordenes = OrdenServicio::query()
            ->whereIn('estado', [OrdenServicio::ESTADO_RECIBIDO, OrdenServicio::ESTADO_EN_DIAGNOSTICO, OrdenServicio::ESTADO_EN_REPARACION])
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->whereDoesntHave('historial', fn ($q) => $q->where('fecha', '>=', $limite))
            ->with('equipo.modelo.marca')
            ->oldest('id')
            ->limit(6)
            ->get();

        $tecnicos = Usuario::query()->whereIn('id', $ordenes->pluck('tecnico_id')->filter())->pluck('nombres', 'id');
        $ordenes->each(fn (OrdenServicio $o) => $o->setAttribute('nombre_tecnico', $tecnicos[$o->tecnico_id] ?? null));

        return ['horas' => $horas, 'ordenes' => $ordenes];
    }

    /**
     * Últimos trabajos entregados que nacieron de una cotización: lo cotizado frente a lo cobrado y a lo que costó.
     *
     * @return Collection<int, array{orden: OrdenServicio, cotizado: float, final: float, costo: float}>
     */
    private function cierres(int $tallerId, ?int $sucursalId): Collection
    {
        $ordenes = OrdenServicio::query()
            ->where('estado', OrdenServicio::ESTADO_ENTREGADO)
            ->whereHas('cotizacion')
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->with('cotizacion')
            ->latest('id')
            ->limit(8)
            ->get()
            ->reverse()
            ->values();

        return app(CierresDeTrabajo::class)->comparar($ordenes, $tallerId);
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
    private function ingresosPorSemana(?int $sucursalId): array
    {
        $desde = now()->startOfWeek()->subWeeks(5);

        $deLaSucursal = fn ($q) => $q->when($sucursalId, fn ($c) => $c->whereHas('orden', fn ($o) => $o->where('sucursal_id', $sucursalId)));

        $pagos = Pago::query()
            ->tap($deLaSucursal)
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
            ->tap($deLaSucursal)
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
    private function cargaPorTecnico(?int $sucursalId): Collection
    {
        $conteo = OrdenServicio::query()
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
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
    private function aprobacion(?int $sucursalId): array
    {
        $porEstado = Cotizacion::query()->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');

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
