<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltraPorSucursal;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Sucursal;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CompraWebController extends Controller
{
    use FiltraPorSucursal;

    public function index(Request $request): View
    {
        $estado = in_array($request->query('estado'), [Compra::BORRADOR, Compra::RECIBIDA, Compra::ANULADA], true) ? $request->query('estado') : null;

        $sucursalId = $this->sucursalElegida($request);

        return view('compras.index', [
            'compras' => Compra::with(['proveedor', 'sucursal'])
                ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
                ->when($estado, fn ($q) => $q->where('estado', $estado))
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'estado' => $estado,
            'sucursales' => $this->sucursalesParaFiltro(),
            'sucursalId' => $sucursalId,
        ]);
    }

    public function create(Request $request): View
    {
        $usuario = $request->user();

        return view('compras.create', [
            'sucursales' => $usuario->sucursales->isNotEmpty() ? $usuario->sucursales : Sucursal::orderBy('nombre')->get(),
            'proveedores' => Proveedor::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
            'productos' => Producto::where('activo', true)->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'unidad', 'iva_porcentaje']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tallerId = (int) $request->user()->taller_id;

        $datos = $request->validate([
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')->where('taller_id', $tallerId)],
            'proveedor_id' => ['nullable', 'integer', Rule::exists('proveedores', 'id')->where('taller_id', $tallerId)],
            'proveedor_nuevo' => ['nullable', 'string', 'max:150'],
            'referencia_factura' => ['nullable', 'string', 'max:60'],
            'fecha_compra' => ['required', 'date'],
            'observaciones' => ['nullable', 'string', 'max:500'],
            'lineas' => ['required', 'array', 'min:1', 'max:50'],
            'lineas.*.producto_id' => ['required', 'integer', Rule::exists('productos', 'id')->where('taller_id', $tallerId)->whereNull('deleted_at')],
            'lineas.*.cantidad' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'lineas.*.costo' => ['required', 'numeric', 'min:0', 'max:1000000'],
        ], [
            'lineas.required' => 'Agregue al menos un producto a la compra.',
            'lineas.min' => 'Agregue al menos un producto a la compra.',
            'lineas.*.producto_id.required' => 'Elija el producto de la lista en cada línea.',
            'lineas.*.producto_id.exists' => 'Uno de los productos no existe. Elíjalo de la lista.',
            'lineas.*.cantidad.gt' => 'La cantidad debe ser mayor que cero.',
        ]);

        if (empty($datos['proveedor_id']) && trim((string) ($datos['proveedor_nuevo'] ?? '')) === '') {
            return back()->withInput()->withErrors(['proveedor_id' => 'Elija un proveedor o escriba el nombre de uno nuevo.']);
        }

        try {
            $compra = DB::transaction(function () use ($datos, $request, $tallerId) {
                $proveedor = ! empty($datos['proveedor_id'])
                    ? Proveedor::findOrFail($datos['proveedor_id'])
                    : Proveedor::firstOrCreate(['taller_id' => $tallerId, 'nombre' => trim($datos['proveedor_nuevo'])], ['activo' => true]);

                $compra = Compra::create([
                    'taller_id' => $tallerId,
                    'sucursal_id' => $datos['sucursal_id'],
                    'proveedor_id' => $proveedor->id,
                    'usuario_id' => $request->user()->id,
                    'referencia_factura' => $datos['referencia_factura'] ?? null,
                    'fecha_compra' => $datos['fecha_compra'],
                    'observaciones' => $datos['observaciones'] ?? null,
                ]);

                foreach ($datos['lineas'] as $linea) {
                    $producto = Producto::findOrFail($linea['producto_id']);
                    CompraDetalle::create([
                        'taller_id' => $tallerId,
                        'compra_id' => $compra->id,
                        'producto_id' => $producto->id,
                        'cantidad' => $linea['cantidad'],
                        'precio_unitario' => $linea['costo'],
                        'descuento' => 0,
                        'iva_porcentaje' => $producto->iva_porcentaje,
                    ]);
                }

                if ($request->boolean('recibir')) {
                    $compra->refresh()->recibir($request->user());
                }

                return $compra;
            });
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['accion' => $e->getMessage()]);
        }

        return redirect()->route('compras.show', $compra->id)->with('exito', $request->boolean('recibir')
            ? 'Compra registrada y recibida: el stock ya subió en el inventario.'
            : 'Compra guardada en borrador. Cuando llegue la mercadería, pulse "Recibir compra".');
    }

    public function show(int $id): View
    {
        return view('compras.show', [
            'compra' => Compra::with(['proveedor', 'sucursal', 'detalles'])->findOrFail($id),
        ]);
    }

    public function recibir(Request $request, int $id): RedirectResponse
    {
        return $this->ejecutar(fn () => Compra::findOrFail($id)->recibir($request->user()), 'Compra recibida: el stock ya está en el inventario.');
    }

    public function anular(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['motivo' => ['required', 'string', 'max:255']], ['motivo.required' => 'Escriba el motivo de la anulación.']);

        return $this->ejecutar(fn () => Compra::findOrFail($id)->anular($datos['motivo']), 'Compra anulada.');
    }

    private function ejecutar(callable $accion, string $mensaje): RedirectResponse
    {
        try {
            $accion();
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back()->with('exito', $mensaje);
    }
}
