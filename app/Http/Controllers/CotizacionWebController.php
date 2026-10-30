<?php

namespace App\Http\Controllers;

use App\Models\Cotizacion;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CotizacionWebController extends Controller
{
    public function index(Request $request): View
    {
        $estado = $request->query('estado');

        $cotizaciones = Cotizacion::with('cliente')
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('cotizaciones.index', compact('cotizaciones', 'estado'));
    }

    public function show(int $id): View
    {
        $cotizacion = Cotizacion::with(['cliente', 'detalles'])->findOrFail($id);

        return view('cotizaciones.show', compact('cotizacion'));
    }

    public function ajustar(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'ajuste_tipo' => ['required', Rule::in(Cotizacion::AJUSTES)],
            'ajuste_valor' => ['required', 'numeric', 'min:0'],
        ]);

        return $this->ejecutar($id, fn (Cotizacion $c) => $c->ajustarGanancia($datos['ajuste_tipo'], (float) $datos['ajuste_valor']), 'Ganancia ajustada.');
    }

    public function quitarAjuste(int $id): RedirectResponse
    {
        return $this->ejecutar($id, fn (Cotizacion $c) => $c->quitarAjusteGanancia(), 'Se quitó el ajuste de ganancia.');
    }

    public function emitir(int $id): RedirectResponse
    {
        return $this->ejecutar($id, fn (Cotizacion $c) => $c->emitir(), 'Cotización enviada al cliente.');
    }

    public function autorizar(Request $request, int $id): RedirectResponse
    {
        return $this->ejecutar($id, fn (Cotizacion $c) => $c->autorizarPrecioBajo($request->user()), 'Precio autorizado.');
    }

    public function aprobar(int $id): RedirectResponse
    {
        return $this->ejecutar($id, fn (Cotizacion $c) => $c->aprobar(), 'Cotización aprobada.');
    }

    public function rechazar(int $id): RedirectResponse
    {
        return $this->ejecutar($id, fn (Cotizacion $c) => $c->rechazar(), 'Cotización rechazada.');
    }

    public function convertir(Request $request, int $id): RedirectResponse
    {
        try {
            $orden = Cotizacion::findOrFail($id)->convertirEnOrden($request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return redirect()->route('ordenes.show', $orden->id)->with('exito', 'Se creó la orden '.$orden->numero.'.');
    }

    private function ejecutar(int $id, callable $accion, string $mensaje): RedirectResponse
    {
        try {
            $accion(Cotizacion::findOrFail($id));
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back()->with('exito', $mensaje);
    }
}
