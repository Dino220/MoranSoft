<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltraPorSucursal;
use App\Models\OrdenServicio;
use App\Models\SesionTrabajo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class MesaTrabajoController extends Controller
{
    use FiltraPorSucursal;

    /** Columnas del tablero, en el orden en que avanza una reparación. */
    public const COLUMNAS = [
        OrdenServicio::ESTADO_RECIBIDO,
        OrdenServicio::ESTADO_EN_DIAGNOSTICO,
        OrdenServicio::ESTADO_ESPERANDO_APROBACION,
        OrdenServicio::ESTADO_EN_REPARACION,
        OrdenServicio::ESTADO_LISTO,
    ];

    public function __invoke(Request $request): View
    {
        $usuario = $request->user();
        $soloMias = $request->boolean('mias')
            || (! $usuario->tienePermiso('ordenes.asignar') && ! $usuario->tienePermiso('ordenes.crear'));

        $sucursalId = $this->sucursalElegida($request);

        $ordenes = OrdenServicio::query()
            ->with(['cliente', 'sucursal', 'equipo.modelo.marca'])
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->whereIn('estado', self::COLUMNAS)
            ->when($soloMias, fn ($q) => $q->where('tecnico_id', $usuario->id))
            ->get()
            ->sortBy([
                fn ($a, $b) => ($b->prioridad === 'urgente') <=> ($a->prioridad === 'urgente'),
                fn ($a, $b) => $a->id <=> $b->id,
            ])
            ->groupBy('estado');

        $sesion = SesionTrabajo::abiertaDe($usuario);
        $sesion?->load('orden');

        $hoy = SesionTrabajo::query()
            ->where('tecnico_id', $usuario->id)
            ->where('inicio', '>=', now()->startOfDay())
            ->get();
        $minutosHoy = (int) $hoy->whereNotNull('fin')->sum('minutos')
            + ($sesion ? (int) $sesion->inicio->diffInMinutes(now()) : 0);

        $todas = $ordenes->flatten();
        $minutosPorOrden = SesionTrabajo::query()
            ->whereIn('orden_servicio_id', $todas->pluck('id'))
            ->whereNotNull('fin')
            ->selectRaw('orden_servicio_id, sum(minutos) as total')
            ->groupBy('orden_servicio_id')
            ->pluck('total', 'orden_servicio_id');

        $paraTrabajar = collect([OrdenServicio::ESTADO_EN_DIAGNOSTICO, OrdenServicio::ESTADO_EN_REPARACION])
            ->flatMap(fn ($e) => $ordenes[$e] ?? collect())
            ->sortBy([fn ($a, $b) => ($b->prioridad === 'urgente') <=> ($a->prioridad === 'urgente'), fn ($a, $b) => $a->id <=> $b->id])
            ->values();

        return view('mesa.index', [
            'minutosPorOrden' => $minutosPorOrden,
            'paraTrabajar' => $paraTrabajar,
            'siguiente' => $paraTrabajar->firstWhere('tecnico_id', $usuario->id),
            'columnas' => self::COLUMNAS,
            'ordenes' => $ordenes,
            'soloMias' => $soloMias,
            'sucursales' => $this->sucursalesParaFiltro(),
            'sucursalId' => $sucursalId,
            'puedeElegir' => $usuario->tienePermiso('ordenes.asignar') || $usuario->tienePermiso('ordenes.crear'),
            'sesion' => $sesion,
            'segundosSesion' => $sesion ? max(0, (int) $sesion->inicio->diffInSeconds(now())) : 0,
            'minutosHoy' => $minutosHoy,
            'sesionesHoy' => $hoy->count(),
            'urgentes' => $ordenes->flatten()->where('prioridad', 'urgente')->count(),
            'mias' => OrdenServicio::query()
                ->where('tecnico_id', $usuario->id)
                ->whereIn('estado', [OrdenServicio::ESTADO_EN_DIAGNOSTICO, OrdenServicio::ESTADO_EN_REPARACION])
                ->count(),
        ]);
    }
}
