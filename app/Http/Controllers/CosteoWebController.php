<?php

namespace App\Http\Controllers;

use App\Models\CosteoHistorial;
use App\Models\InsumoBase;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Services\Costeo;
use App\Services\ParametrosTaller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Cómo se arma el precio de cada servicio: insumos al último costo de compra, insumos base,
 * mano de obra y margen. Aquí el propietario ajusta horas, tarifa y margen.
 */
class CosteoWebController extends Controller
{
    public function index(Request $request, Costeo $costeo): View
    {
        $sucursales = Sucursal::orderBy('nombre')->get();
        $sucursal = $sucursales->firstWhere('id', (int) $request->query('sucursal')) ?? $sucursales->first();

        $base = InsumoBase::with('producto')->get();
        $filasBase = $this->filas($base, $sucursal, $costeo);

        $servicios = Servicio::with('insumos.producto')->orderBy('nombre')->get()->map(function (Servicio $s) use ($sucursal, $costeo, $filasBase) {
            $filas = $this->filas($s->insumos, $sucursal, $costeo);

            return [
                'servicio' => $s,
                'insumos' => $filas['filas'],
                'costeo' => $sucursal ? $costeo->costear($s, $sucursal) : null,
                'base' => $filasBase,
                'historial' => $sucursal
                    ? CosteoHistorial::where('servicio_id', $s->id)->where('sucursal_id', $sucursal->id)->orderByDesc('id')->limit(5)->get()
                    : collect(),
            ];
        });

        $taller = Taller::findOrFail($request->user()->taller_id);

        return view('costeo.index', [
            'sucursales' => $sucursales,
            'sucursal' => $sucursal,
            'servicios' => $servicios,
            'base' => $filasBase,
            'metodo' => Costeo::METODOS[$costeo->metodo($taller)],
            'variaciones' => $sucursal ? $costeo->variaciones($sucursal) : collect(),
            'indirectoPorHora' => $costeo->indirectoPorHora($taller),
            'merma' => (float) (new ParametrosTaller)->obtener($taller, 'merma_porcentaje'),
        ]);
    }

    /**
     * Guarda una foto del costeo actual de todos los servicios activos de la sucursal.
     */
    public function foto(Request $request, Costeo $costeo): RedirectResponse
    {
        $sucursal = Sucursal::findOrFail((int) $request->input('sucursal'));
        $servicios = Servicio::where('activo', true)->get();

        foreach ($servicios as $servicio) {
            $costeo->fotografiar($servicio, $sucursal, $request->user(), 'Foto manual');
        }

        return back()->with('exito', 'Se guardó el costeo actual de '.$servicios->count().' servicios.');
    }

    public function update(Request $request, int $id, Costeo $costeo): RedirectResponse
    {
        $datos = $request->validate([
            'horas_estandar' => ['required', 'numeric', 'min:0', 'max:200'],
            'tarifa_hora' => ['required', 'numeric', 'min:0', 'max:1000'],
            'margen_porcentaje' => ['required', 'numeric', 'min:0', 'max:500'],
        ]);

        $servicio = Servicio::findOrFail($id);
        $servicio->update($datos);

        if ($sucursal = Sucursal::find((int) $request->input('sucursal'))) {
            $costeo->fotografiar($servicio, $sucursal, $request->user(), 'Cambio de horas, tarifa o margen');
        }

        return back()->with('exito', 'Costeo de "'.$servicio->nombre.'" actualizado.');
    }

    /**
     * @param  iterable<mixed>  $insumos
     * @return array{filas: array<int, array<string, mixed>>, total: float}
     */
    private function filas(iterable $insumos, ?Sucursal $sucursal, Costeo $costeo): array
    {
        $filas = [];
        $total = 0.0;

        foreach ($insumos as $insumo) {
            $costo = $sucursal && $insumo->producto ? $costeo->costoUnitario($sucursal, $insumo->producto) : null;
            $subtotal = $costo === null ? null : round((float) $insumo->cantidad * $costo, 2);
            $total += $subtotal ?? 0;

            $filas[] = [
                'nombre' => $insumo->producto->nombre ?? '—',
                'unidad' => $insumo->producto->unidad ?? '',
                'cantidad' => (float) $insumo->cantidad,
                'costo' => $costo,
                'subtotal' => $subtotal,
            ];
        }

        return ['filas' => $filas, 'total' => round($total, 2)];
    }
}
