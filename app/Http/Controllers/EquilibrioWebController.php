<?php

namespace App\Http\Controllers;

use App\Models\GastoFijo;
use App\Models\OrdenServicio;
use App\Models\Servicio;
use App\Services\CierresDeTrabajo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Punto de equilibrio: cuánto debe facturar el taller al mes para cubrir sus gastos fijos,
 * según el margen que realmente deja cada trabajo.
 */
class EquilibrioWebController extends Controller
{
    public function index(Request $request, CierresDeTrabajo $cierres): View
    {
        $tallerId = $request->user()->taller_id;
        $gastos = GastoFijo::orderBy('concepto')->get();
        $totalGastos = round((float) $gastos->where('activo', true)->sum('monto_mensual'), 2);

        // Margen de contribución real: lo que sobra de cada dólar vendido, en los trabajos entregados de los últimos 90 días.
        $entregadas = OrdenServicio::query()
            ->where('estado', OrdenServicio::ESTADO_ENTREGADO)
            ->whereRaw('coalesce(fecha_entrega, updated_at) >= ?', [now()->subDays(90)])
            ->get();

        $ventas = round((float) $entregadas->sum('subtotal'), 2);
        $costo = round(collect($cierres->costoPorOrden($entregadas, $tallerId))->sum(fn ($c) => $c['repuestos'] + $c['mano_obra']), 2);

        $ratio = null;
        $origen = null;

        if ($ventas > 0 && $ventas > $costo) {
            $ratio = ($ventas - $costo) / $ventas;
            $origen = 'real';
        } else {
            $margen = (float) Servicio::where('activo', true)->avg('margen_porcentaje');

            if ($margen > 0) {
                $ratio = $margen / (100 + $margen);
                $origen = 'estimado';
            }
        }

        $equilibrio = $ratio !== null && $ratio > 0 && $totalGastos > 0 ? round($totalGastos / $ratio, 2) : null;

        $facturadoMes = round((float) OrdenServicio::query()
            ->where('estado', OrdenServicio::ESTADO_ENTREGADO)
            ->whereRaw('coalesce(fecha_entrega, updated_at) >= ?', [now()->startOfMonth()])
            ->sum('subtotal'), 2);

        return view('equilibrio.index', [
            'gastos' => $gastos,
            'totalGastos' => $totalGastos,
            'ratio' => $ratio,
            'origen' => $origen,
            'trabajos' => $entregadas->count(),
            'equilibrio' => $equilibrio,
            'facturadoMes' => $facturadoMes,
            'avance' => $equilibrio ? min(100, (int) round($facturadoMes / $equilibrio * 100)) : null,
            'falta' => $equilibrio ? max(0, round($equilibrio - $facturadoMes, 2)) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'concepto' => ['required', 'string', 'max:100'],
            'monto_mensual' => ['required', 'numeric', 'gt:0', 'max:1000000'],
        ]);

        GastoFijo::create($datos + ['taller_id' => $request->user()->taller_id, 'activo' => true]);

        return back()->with('exito', 'Gasto agregado.');
    }

    public function destroy(int $id): RedirectResponse
    {
        GastoFijo::findOrFail($id)->delete();

        return back()->with('exito', 'Gasto quitado.');
    }
}
