<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Notificacion;
use App\Models\OrdenServicio;
use App\Models\PlantillaNotificacion;
use App\Models\Taller;
use App\Services\CotizacionPdf;
use App\Services\Notificador;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Avisos manuales al cliente (aparecen en su app) y edición de los textos de los avisos.
 */
class AvisoWebController extends Controller
{
    public function index(Request $request, Notificador $notificador): View
    {
        $taller = Taller::findOrFail($request->user()->taller_id);
        $notificador->asegurarPlantillas($taller);

        $ordenes = OrdenServicio::query()
            ->with(['cliente', 'equipo.modelo.marca'])
            ->latest('id')->limit(150)->get();

        return view('avisos.index', [
            'ordenes' => $ordenes,
            'seleccionada' => $request->integer('orden') ?: null,
            'plantillas' => PlantillaNotificacion::where('activo', true)->orderBy('automatica')->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'titulo', 'mensaje']),
            'historial' => Notificacion::with(['cliente', 'orden'])->whereNotNull('enviada_por_id')->latest('id')->limit(30)->get(),
        ]);
    }

    public function enviar(Request $request, Notificador $notificador, CotizacionPdf $pdf): RedirectResponse
    {
        $datos = $request->validate([
            'orden_id' => ['required', 'integer'],
            'titulo' => ['required', 'string', 'max:120'],
            'mensaje' => ['required', 'string', 'max:600'],
        ], ['orden_id.required' => 'Elija la orden del cliente.']);

        $orden = OrdenServicio::with('equipo.modelo.marca')->findOrFail($datos['orden_id']);
        $cliente = Cliente::findOrFail($orden->cliente_id);
        $taller = Taller::findOrFail($orden->taller_id);

        $variables = $notificador->variables($taller, $cliente, $orden);
        $titulo = $notificador->rellenar($datos['titulo'], $variables);
        $mensaje = $notificador->rellenar($datos['mensaje'], $variables);

        $notificador->paraCliente($cliente, 'aviso_manual', $titulo, $mensaje, $orden, null, $request->user());

        $numero = $pdf->telefonoWhatsapp($cliente->celular ?? $cliente->telefono);
        $whatsapp = $numero ? 'https://wa.me/'.$numero.'?text='.rawurlencode($titulo."\n".$mensaje) : null;

        return back()->with('exito', 'Aviso enviado a '.trim($cliente->nombres.' '.$cliente->apellidos).'. Lo verá en su app.')->with('whatsapp', $whatsapp);
    }

    public function plantillas(Request $request, Notificador $notificador): View
    {
        $notificador->asegurarPlantillas(Taller::findOrFail($request->user()->taller_id));

        return view('avisos.plantillas', [
            'plantillas' => PlantillaNotificacion::orderByDesc('automatica')->orderBy('nombre')->get(),
            'variables' => ['{cliente}', '{orden}', '{equipo}', '{taller}', '{dias}', '{limite}', '{monto}'],
        ]);
    }

    public function actualizarPlantilla(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:120'],
            'mensaje' => ['required', 'string', 'max:600'],
        ]);

        $plantilla = PlantillaNotificacion::findOrFail($id);
        $plantilla->update($datos + ['activo' => $request->boolean('activo')]);

        return back()->with('exito', 'Plantilla «'.$plantilla->nombre.'» guardada.');
    }
}
