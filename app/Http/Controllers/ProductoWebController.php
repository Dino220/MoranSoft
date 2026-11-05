<?php

namespace App\Http\Controllers;

use App\Models\InventarioLote;
use App\Models\InventarioSucursal;
use App\Models\Producto;
use App\Models\Taller;
use App\Services\ParametrosTaller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductoWebController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('q', ''));

        $productos = Producto::query()
                ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w->where('nombre', 'like', '%'.$buscar.'%')->orWhere('codigo', 'like', '%'.$buscar.'%')))
                ->orderBy('nombre')
                ->paginate(20)
                ->withQueryString();

        // Último costo de compra de cada producto de la página (el lote más reciente).
        $costos = InventarioLote::query()->whereIn('producto_id', $productos->pluck('id'))
            ->orderByDesc('fecha_ingreso')->orderByDesc('id')->get(['producto_id', 'costo_unitario'])
            ->unique('producto_id')->pluck('costo_unitario', 'producto_id');

        return view('productos.index', [
            'productos' => $productos,
            'costos' => $costos,
            'existencias' => InventarioSucursal::query()->selectRaw('producto_id, sum(stock) as total')->groupBy('producto_id')->pluck('total', 'producto_id'),
            'buscar' => $buscar,
        ]);
    }

    public function create(Request $request, ParametrosTaller $parametros): View
    {
        $iva = (float) $parametros->obtener(Taller::findOrFail($request->user()->taller_id), 'iva_porcentaje');

        return view('productos.form', ['producto' => null, 'ivaPorDefecto' => $iva, 'volver' => $request->query('volver')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $producto = Producto::create($this->validar($request, null) + ['taller_id' => $request->user()->taller_id]);

        $destino = $request->input('volver') === 'compra' ? route('compras.create') : route('productos.index');

        return redirect($destino)->with('exito', 'Producto "'.$producto->nombre.'" creado. Ya puede incluirlo en una compra.');
    }

    public function edit(int $id): View
    {
        return view('productos.form', ['producto' => Producto::findOrFail($id), 'ivaPorDefecto' => 0.0, 'volver' => null]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $producto = Producto::findOrFail($id);
        $producto->update($this->validar($request, $producto));

        return redirect()->route('productos.index')->with('exito', 'Producto actualizado.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request, ?Producto $producto): array
    {
        $request->merge(['codigo' => strtoupper(trim((string) $request->input('codigo')))]);

        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('productos', 'codigo')->where('taller_id', $request->user()->taller_id)->ignore($producto?->id)],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'unidad' => ['required', 'string', 'max:20'],
            'precio_venta' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'iva_porcentaje' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'codigo.unique' => 'Ya existe un producto con ese código.',
            'codigo.alpha_dash' => 'El código solo puede tener letras, números y guiones.',
        ]);

        $datos['requiere_serie'] = false;
        $datos['activo'] = $request->boolean('activo', true);

        return $datos;
    }
}
