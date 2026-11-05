<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltraPorSucursal;
use App\Models\Cotizacion;
use App\Models\OrdenServicio;
use App\Models\Pago;
use App\Models\SesionTrabajo;
use App\Models\Usuario;
use App\Services\CierresDeTrabajo;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
}
