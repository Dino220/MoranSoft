<?php

namespace App\Http\Controllers;

use App\Models\CategoriaProducto;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Categorías de productos propias de cada taller (repuestos electrónicos, consumibles, lubricantes…),
 * con un prefijo opcional para generar códigos únicos como REP-001.
 */
class CategoriaProductoWebController extends Controller
{
    public function index(): View
    {
        return view('categorias.index', ['categorias' => CategoriaProducto::withCount('productos')->orderBy('nombre')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tallerId = $request->user()->taller_id;
        $request->merge([
            'nombre' => trim((string) $request->input('nombre')),
            'prefijo' => strtoupper(trim((string) $request->input('prefijo'))) ?: null,
        ]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('categorias_producto', 'nombre')->where('taller_id', $tallerId)],
            'prefijo' => ['nullable', 'string', 'min:2', 'max:10', 'alpha_num', Rule::unique('categorias_producto', 'prefijo')->where('taller_id', $tallerId)],
            'mano_obra_incluida' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ], [
            'nombre.unique' => 'Ya existe una categoría con ese nombre.',
            'prefijo.unique' => 'Ese prefijo ya lo usa otra categoría.',
            'prefijo.alpha_num' => 'El prefijo solo puede tener letras y números.',
        ]);

        CategoriaProducto::create($datos + ['taller_id' => $tallerId]);

        return back()->with('exito', 'Categoría creada.');
    }

    /** Mano de obra que se suma al precio de los repuestos de esta categoría al cotizar. */
    public function update(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['mano_obra_incluida' => ['nullable', 'numeric', 'min:0', 'max:100000']]);

        CategoriaProducto::findOrFail($id)->update(['mano_obra_incluida' => $datos['mano_obra_incluida'] ?? null]);

        return back()->with('exito', 'Mano de obra de la categoría actualizada.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $categoria = CategoriaProducto::withCount('productos')->findOrFail($id);

        if ($categoria->productos_count > 0) {
            return back()->withErrors(['accion' => 'La categoría tiene productos. Cámbieles la categoría antes de quitarla.']);
        }

        $categoria->delete();

        return back()->with('exito', 'Categoría quitada.');
    }
}
