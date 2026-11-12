<?php

namespace App\Http\Controllers;

use App\Models\AmpliacionOrden;
use App\Models\OrdenServicio;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Services\ParametrosTaller;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AmpliacionOrdenWebController extends Controller
{
    /**
     * El técnico propone un trabajo adicional con su motivo.
     */
    public function store(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'servicio_id' => ['nullable', 'integer'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'precio' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'motivo' => ['required', 'string', 'min:5', 'max:500'],
        ], ['motivo.required' => 'Explique qué encontró y por qué hace falta.', 'motivo.min' => 'Explique qué encontró y por qué hace falta.']);

        $orden = OrdenServicio::findOrFail($id);

        if (in_array($orden->estado, [OrdenServicio::ESTADO_ENTREGADO, OrdenServicio::ESTADO_CANCELADO], true)) {
            return back()->withErrors(['accion' => 'La orden ya está cerrada.']);
        }

        if ((new ParametrosTaller)->precioCerrado(Taller::findOrFail($orden->taller_id))) {
            return back()->withErrors(['accion' => 'Este taller trabaja con precio cerrado: el taller asume los costos adicionales y no se proponen trabajos extra.']);
        }

        $servicio = ! empty($datos['servicio_id']) ? Servicio::find($datos['servicio_id']) : null;
        $descripcion = $servicio?->nombre ?? trim((string) ($datos['descripcion'] ?? ''));

        if ($descripcion === '') {
            return back()->withInput()->withErrors(['accion' => 'Elija un servicio o describa el trabajo adicional.']);
        }

        $precio = $servicio !== null
            ? $servicio->costear(Sucursal::findOrFail($orden->sucursal_id))['precio_sugerido']
            : ($datos['precio'] ?? null);

        AmpliacionOrden::create([
            'taller_id' => $request->user()->taller_id,
            'orden_servicio_id' => $orden->id,
            'servicio_id' => $servicio?->id,
            'descripcion' => $descripcion,
            'precio' => $precio,
            'motivo' => trim($datos['motivo']),
            'solicitante_id' => $request->user()->id,
        ]);

        return back()->with('exito', 'Propuesta enviada al propietario. No siga con ese trabajo hasta que la apruebe.');
    }

    public function aprobar(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'precio' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'nota_resolucion' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->resolver(fn (AmpliacionOrden $a) => $a->aprobar($request->user(), isset($datos['precio']) ? (float) $datos['precio'] : null, $datos['nota_resolucion'] ?? null), $id, 'Trabajo adicional aprobado y agregado a la orden.');
    }

    public function rechazar(Request $request, int $id): RedirectResponse
    {
        $nota = $request->validate(['nota_resolucion' => ['nullable', 'string', 'max:500']])['nota_resolucion'] ?? null;

        return $this->resolver(fn (AmpliacionOrden $a) => $a->rechazar($request->user(), $nota), $id, 'Propuesta rechazada.');
    }

    private function resolver(callable $accion, int $id, string $mensaje): RedirectResponse
    {
        try {
            $accion(AmpliacionOrden::findOrFail($id));
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back()->with('exito', $mensaje);
    }
}
