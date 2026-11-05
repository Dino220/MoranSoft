<?php

namespace App\Http\Controllers;

use App\Models\InsumoBase;
use App\Models\Producto;
use App\Models\SolicitudInsumo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InsumoBaseWebController extends Controller
{
    public function index(): View
    {
        $base = InsumoBase::with('producto')->get()->sortBy(fn ($i) => $i->producto->nombre ?? '');

        return view('insumos-base.index', [
            'pendientes' => SolicitudInsumo::with(['producto', 'solicitante', 'orden'])->where('estado', SolicitudInsumo::PENDIENTE)->oldest('id')->get(),
            'base' => $base,
            'productos' => Producto::where('activo', true)->whereNotIn('id', $base->pluck('producto_id'))->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'unidad']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'producto_id' => ['required', 'integer'],
            'cantidad' => ['required', 'numeric', 'gt:0'],
        ]);

        $producto = Producto::find($datos['producto_id']);

        if ($producto === null) {
            return back()->withInput()->withErrors(['producto_id' => 'Elija un producto de la lista.']);
        }

        InsumoBase::updateOrCreate(
            ['taller_id' => $request->user()->taller_id, 'producto_id' => $producto->id],
            ['cantidad' => $datos['cantidad']],
        );

        return back()->with('exito', '"'.$producto->nombre.'" quedó como insumo base.');
    }

    public function destroy(int $id): RedirectResponse
    {
        InsumoBase::findOrFail($id)->delete();

        return back()->with('exito', 'Insumo quitado de la lista base.');
    }
}
