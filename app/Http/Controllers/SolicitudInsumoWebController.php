<?php

namespace App\Http\Controllers;

use App\Models\InsumoBase;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\SolicitudInsumo;
use App\Services\UsoInsumosBase;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SolicitudInsumoWebController extends Controller
{
    /**
     * El técnico pide cambiar la cantidad de un insumo solo para esta orden.
     */
    public function store(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'producto_id' => ['required', 'integer'],
            'cantidad_solicitada' => ['required', 'numeric', 'min:0'],
            'motivo' => ['required', 'string', 'min:5', 'max:500'],
        ], ['motivo.required' => 'Explique por qué necesita el cambio.', 'motivo.min' => 'Explique por qué necesita el cambio.']);

        $orden = OrdenServicio::findOrFail($id);

        if (in_array($orden->estado, [OrdenServicio::ESTADO_ENTREGADO, OrdenServicio::ESTADO_CANCELADO], true)) {
            return back()->withErrors(['accion' => 'La orden ya está cerrada.']);
        }

        $producto = Producto::find($datos['producto_id']);

        if ($producto === null) {
            return back()->withInput()->withErrors(['producto_id' => 'Elija un insumo de la lista.']);
        }

        SolicitudInsumo::create([
            'taller_id' => $request->user()->taller_id,
            'orden_servicio_id' => $orden->id,
            'producto_id' => $producto->id,
            'cantidad_prevista' => $this->cantidadVigente($orden->id, $producto->id),
            'cantidad_solicitada' => $datos['cantidad_solicitada'],
            'motivo' => trim($datos['motivo']),
            'solicitante_id' => $request->user()->id,
        ]);

        return back()->with('exito', 'Solicitud enviada al propietario. Mientras tanto, siga con la cantidad definida.');
    }

    /**
     * El técnico registra el consumo de los insumos base de la orden, con las cantidades definidas.
     */
    public function registrarUso(Request $request, int $id, UsoInsumosBase $uso): RedirectResponse
    {
        try {
            $cantidad = $uso->registrar(OrdenServicio::findOrFail($id), $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back()->with('exito', 'Se registró el uso de '.$cantidad.' insumo(s) base y se descontaron del inventario.');
    }

    public function aprobar(Request $request, int $id): RedirectResponse
    {
        return $this->resolver($request, $id, true);
    }

    public function rechazar(Request $request, int $id): RedirectResponse
    {
        return $this->resolver($request, $id, false);
    }

    private function resolver(Request $request, int $id, bool $aprobar): RedirectResponse
    {
        $nota = $request->validate(['nota_resolucion' => ['nullable', 'string', 'max:500']])['nota_resolucion'] ?? null;

        try {
            SolicitudInsumo::findOrFail($id)->resolver($aprobar, $request->user(), $nota);
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back()->with('exito', $aprobar ? 'Cambio aprobado solo para esa orden.' : 'Solicitud rechazada.');
    }

    /**
     * Cantidad que rige hoy en la orden: la última aprobada, o la de la lista base.
     */
    private function cantidadVigente(int $ordenId, int $productoId): float
    {
        $aprobada = SolicitudInsumo::where('orden_servicio_id', $ordenId)->where('producto_id', $productoId)
            ->where('estado', SolicitudInsumo::APROBADA)->latest('id')->first();

        return (float) ($aprobada?->cantidad_solicitada ?? InsumoBase::where('producto_id', $productoId)->value('cantidad') ?? 0);
    }
}
