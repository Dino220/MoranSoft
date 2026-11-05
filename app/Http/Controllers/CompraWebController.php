<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltraPorSucursal;
use App\Models\Compra;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
