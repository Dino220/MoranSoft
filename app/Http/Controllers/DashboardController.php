<?php

namespace App\Http\Controllers;

use App\Models\Cotizacion;
use App\Models\OrdenServicio;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $porEstado = OrdenServicio::query()
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        return view('dashboard', [
            'porEstado' => $porEstado,
            'activas' => $porEstado->except([OrdenServicio::ESTADO_ENTREGADO, OrdenServicio::ESTADO_CANCELADO])->sum(),
            'recientes' => OrdenServicio::with(['cliente', 'equipo.modelo.marca'])->latest('id')->limit(8)->get(),
            'cotizacionesBorrador' => Cotizacion::where('estado', Cotizacion::BORRADOR)->count(),
            'cotizacionesPorAutorizar' => Cotizacion::where('estado', Cotizacion::BORRADOR)
                ->where('requiere_autorizacion', true)
                ->whereNull('autorizada_por_usuario_id')
                ->count(),
        ]);
    }
}
