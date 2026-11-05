<?php

namespace App\Http\Controllers;

use App\Models\InsumoBase;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Services\Inventario;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Cómo se arma el precio de cada servicio: insumos al último costo de compra, insumos base,
 * mano de obra y margen. Aquí el propietario ajusta horas, tarifa y margen.
 */
class CosteoWebController extends Controller
{
    public function index(Request $request, Inventario $inventario): View
    {
        $sucursales = Sucursal::orderBy('nombre')->get();
        $sucursal = $sucursales->firstWhere('id', (int) $request->query('sucursal')) ?? $sucursales->first();

        $base = InsumoBase::with('producto')->get();
        $filasBase = $this->filas($base, $sucursal, $inventario);

        $servicios = Servicio::with('insumos.producto')->orderBy('nombre')->get()->map(function (Servicio $s) use ($sucursal, $inventario, $filasBase) {
            $filas = $this->filas($s->insumos, $sucursal, $inventario);

            return [
                'servicio' => $s,
                'insumos' => $filas['filas'],
                'costeo' => $sucursal ? $s->costear($sucursal) : null,
                'base' => $filasBase,
            ];
        });

        return view('costeo.index', [
            'sucursales' => $sucursales,
            'sucursal' => $sucursal,
            'servicios' => $servicios,
            'base' => $filasBase,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'horas_estandar' => ['required', 'numeric', 'min:0', 'max:200'],
            'tarifa_hora' => ['required', 'numeric', 'min:0', 'max:1000'],
            'margen_porcentaje' => ['required', 'numeric', 'min:0', 'max:500'],
        ]);

        $servicio = Servicio::findOrFail($id);
        $servicio->update($datos);

        return back()->with('exito', 'Costeo de "'.$servicio->nombre.'" actualizado.');
    }

    /**
     * @param  iterable<mixed>  $insumos
     * @return array{filas: array<int, array<string, mixed>>, total: float}
     */
    private function filas(iterable $insumos, ?Sucursal $sucursal, Inventario $inventario): array
    {
        $filas = [];
        $total = 0.0;

        foreach ($insumos as $insumo) {
            $costo = $sucursal && $insumo->producto ? $inventario->ultimoCosto($sucursal, $insumo->producto) : null;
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
