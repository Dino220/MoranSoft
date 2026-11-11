<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltraPorSucursal;
use App\Models\Cotizacion;
use App\Models\OrdenDetalle;
use App\Models\OrdenServicio;
use App\Models\Pago;
use App\Models\SesionTrabajo;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\CierresDeTrabajo;
use App\Services\ParametrosTaller;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteWebController extends Controller
{
    use FiltraPorSucursal;

    public function index(Request $request): View
    {
        [$desde, $hasta] = $this->rango($request);
        $tallerId = (int) $request->user()->taller_id;
        $sucursalId = $this->sucursalElegida($request);
        $enSucursal = fn ($q) => $q->when($sucursalId, fn ($c) => $c->where('sucursal_id', $sucursalId));
        $cierres = $this->cierres($desde, $hasta, $tallerId, $sucursalId);

        $aceptadas = Cotizacion::query()->tap($enSucursal)->whereBetween('created_at', [$desde, $hasta])->whereIn('estado', Cotizacion::APROBADAS)->count();
        $respondidas = $aceptadas + Cotizacion::query()->tap($enSucursal)->whereBetween('created_at', [$desde, $hasta])->where('estado', Cotizacion::RECHAZADA)->count();

        $sesiones = SesionTrabajo::query()
            ->when($sucursalId, fn ($q) => $q->whereHas('orden', fn ($o) => $o->where('sucursal_id', $sucursalId)))
            ->whereNotNull('fin')->whereBetween('inicio', [$desde, $hasta])->get();
        $nombres = Usuario::query()->whereIn('id', $sesiones->pluck('tecnico_id')->unique())->get(['id', 'nombres', 'apellidos'])
            ->mapWithKeys(fn (Usuario $u) => [$u->id => trim($u->nombres.' '.$u->apellidos)]);

        return view('reportes.index', [
            'desde' => $desde,
            'hasta' => $hasta,
            'ingresadas' => OrdenServicio::query()->tap($enSucursal)->whereBetween('created_at', [$desde, $hasta])->count(),
            'entregadas' => OrdenServicio::query()->tap($enSucursal)->where('estado', OrdenServicio::ESTADO_ENTREGADO)->whereBetween('updated_at', [$desde, $hasta])->count(),
            'cobrado' => round((float) Pago::query()
                ->when($sucursalId, fn ($q) => $q->whereHas('orden', fn ($o) => $o->where('sucursal_id', $sucursalId)))
                ->where('anulado', false)->whereBetween('fecha', [$desde, $hasta])->sum('monto'), 2),
            'aceptadas' => $aceptadas,
            'respondidas' => $respondidas,
            'cierres' => $cierres,
            'tiempoPromedio' => $this->tiempoPromedio($desde, $hasta, $sucursalId),
            'serviciosFrecuentes' => $this->serviciosFrecuentes($desde, $hasta, $sucursalId),
            'repuestosUsados' => $this->repuestosUsados($desde, $hasta, $tallerId, $sucursalId),
            'tiempoMuerto' => $this->tiempoMuerto($desde, $hasta, $tallerId, $sesiones),
            'sucursales' => $this->sucursalesParaFiltro(),
            'sucursalId' => $sucursalId,
            'tecnicos' => $sesiones->groupBy('tecnico_id')->map(fn (Collection $g, $id) => [
                'nombre' => $nombres[$id] ?? 'Técnico',
                'minutos' => (int) $g->sum('minutos'),
                'costo' => round((float) $g->sum('costo_mano_obra'), 2),
                'sesiones' => $g->count(),
            ])->sortByDesc('minutos')->values(),
        ]);
    }

    public function cierresCsv(Request $request): StreamedResponse
    {
        [$desde, $hasta] = $this->rango($request);
        $cierres = $this->cierres($desde, $hasta, (int) $request->user()->taller_id, $this->sucursalElegida($request));

        return response()->streamDownload(function () use ($cierres) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, ['Orden', 'Cotizado', 'Cobrado', 'Diferencia', 'Repuestos (costo)', 'Mano de obra (costo)', 'Costo real', 'Margen']);
            foreach ($cierres as $c) {
                fputcsv($salida, [
                    $c['orden']->numero, $c['cotizado'], $c['final'], round($c['final'] - $c['cotizado'], 2),
                    $c['repuestos'], $c['mano_obra'], $c['costo'], round($c['final'] - $c['costo'], 2),
                ]);
            }
            fclose($salida);
        }, 'cierres-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function rango(Request $request): array
    {
        $parsear = function (?string $texto, Carbon $defecto): Carbon {
            try {
                return $texto ? Carbon::parse($texto) : $defecto;
            } catch (\Throwable) {
                return $defecto;
            }
        };

        $desde = $parsear($request->query('desde'), now()->startOfMonth())->startOfDay();
        $hasta = $parsear($request->query('hasta'), now())->endOfDay();

        return $hasta->lt($desde) ? [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()] : [$desde, $hasta];
    }

    private function cierres(Carbon $desde, Carbon $hasta, int $tallerId, ?int $sucursalId): Collection
    {
        $ordenes = OrdenServicio::query()
            ->where('estado', OrdenServicio::ESTADO_ENTREGADO)
            ->whereBetween('updated_at', [$desde, $hasta])
            ->whereHas('cotizacion')
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->with('cotizacion')
            ->orderBy('id')
            ->get();

        return app(CierresDeTrabajo::class)->comparar($ordenes, $tallerId);
    }

    /**
     * Días promedio entre que entra una orden y se entrega, de las entregadas en el rango.
     *
     * @return array{dias: float|null, ordenes: int}
     */
    private function tiempoPromedio(Carbon $desde, Carbon $hasta, ?int $sucursalId): array
    {
        $ordenes = OrdenServicio::query()
            ->where('estado', OrdenServicio::ESTADO_ENTREGADO)
            ->whereNotNull('fecha_entrega')
            ->whereBetween('fecha_entrega', [$desde, $hasta])
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->get(['id', 'created_at', 'fecha_entrega']);

        if ($ordenes->isEmpty()) {
            return ['dias' => null, 'ordenes' => 0];
        }

        $dias = $ordenes->avg(fn (OrdenServicio $o) => max(0, $o->created_at->diffInMinutes($o->fecha_entrega, false)) / 1440);

        return ['dias' => round((float) $dias, 1), 'ordenes' => $ordenes->count()];
    }

    /**
     * Servicios (mano de obra) que más se cobran en las órdenes del rango.
     *
     * @return Collection<int, object{descripcion: string, veces: int}>
     */
    private function serviciosFrecuentes(Carbon $desde, Carbon $hasta, ?int $sucursalId): Collection
    {
        return OrdenDetalle::query()
            ->where('tipo', 'mano_obra')
            ->whereHas('orden', fn ($o) => $o->whereBetween('created_at', [$desde, $hasta])->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId)))
            ->selectRaw('descripcion, count(*) as veces')
            ->groupBy('descripcion')
            ->orderByDesc('veces')
            ->limit(5)
            ->get();
    }

    /**
     * Repuestos que más se despachan a órdenes en el rango.
     *
     * @return Collection<int, object{nombre: string, unidad: string, total: float}>
     */
    private function repuestosUsados(Carbon $desde, Carbon $hasta, int $tallerId, ?int $sucursalId): Collection
    {
        return DB::table('orden_detalles')
            ->join('ordenes_servicio', 'ordenes_servicio.id', '=', 'orden_detalles.orden_servicio_id')
            ->join('productos', 'productos.id', '=', 'orden_detalles.producto_id')
            ->where('orden_detalles.taller_id', $tallerId)
            ->whereNull('orden_detalles.deleted_at')
            ->whereBetween('ordenes_servicio.created_at', [$desde, $hasta])
            ->when($sucursalId, fn ($q) => $q->where('ordenes_servicio.sucursal_id', $sucursalId))
            ->selectRaw('productos.nombre as nombre, productos.unidad as unidad, sum(orden_detalles.cantidad) as total')
            ->groupBy('productos.id', 'productos.nombre', 'productos.unidad')
            ->orderByDesc('total')
            ->limit(5)
            ->get();
    }

    /**
     * Tiempo muerto: horas de jornada de cada técnico que no se cargaron a ninguna orden.
     * Según el contador, el sueldo de las horas trabajadas en órdenes es costo; el resto es gasto.
     *
     * @param  Collection<int, SesionTrabajo>  $sesiones
     * @return array{filas: Collection<int, array<string, mixed>>, jornada: int, dias: int, gasto: float}
     */
    private function tiempoMuerto(Carbon $desde, Carbon $hasta, int $tallerId, Collection $sesiones): array
    {
        $jornada = (int) app(ParametrosTaller::class)->obtener(Taller::findOrFail($tallerId), 'horas_jornada_diaria');
        $dias = 0;

        for ($d = $desde->copy(); $d->lte(min($hasta, now()->endOfDay())); $d->addDay()) {
            if ($d->isWeekday()) {
                $dias++;
            }
        }

        $disponibles = $dias * $jornada;
        $tecnicos = Usuario::query()->where('activo', true)->whereHas('rol', fn ($q) => $q->where('nombre', 'TECNICO'))->orderBy('nombres')->get();

        $filas = $tecnicos->map(function (Usuario $t) use ($sesiones, $disponibles) {
            $horas = round($sesiones->where('tecnico_id', $t->id)->sum('minutos') / 60, 1);
            $muertas = max(0, round($disponibles - $horas, 1));

            return [
                'nombre' => trim($t->nombres.' '.$t->apellidos),
                'disponibles' => $disponibles,
                'trabajadas' => $horas,
                'muertas' => $muertas,
                'gasto' => round($muertas * (float) $t->costo_hora, 2),
            ];
        })->values();

        return ['filas' => $filas, 'jornada' => $jornada, 'dias' => $dias, 'gasto' => round((float) $filas->sum('gasto'), 2)];
    }
}
