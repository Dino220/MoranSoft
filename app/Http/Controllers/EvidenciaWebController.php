<?php

namespace App\Http\Controllers;

use App\Models\OrdenEvidencia;
use App\Models\OrdenServicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fotos de la orden (recepción, diagnóstico, reparación, entrega). Se reducen al guardarlas
 * y viven en el disco privado, nunca en la base de datos.
 */
class EvidenciaWebController extends Controller
{
    public function store(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'fotos' => ['required', 'array', 'min:1', 'max:10'],
            'fotos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'tipo' => ['required', Rule::in(['recepcion', 'diagnostico', 'reparacion', 'entrega', 'otro'])],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ], [
            'fotos.required' => 'Elija al menos una foto.',
            'fotos.max' => 'Suba hasta 10 fotos a la vez.',
            'fotos.*.mimes' => 'Las fotos deben ser JPG, PNG o WEBP.',
            'fotos.*.max' => 'Cada foto puede pesar hasta 20 MB.',
            'fotos.*.uploaded' => 'No se pudo subir una foto: es muy pesada para el servidor. Pruebe con una más liviana.',
        ]);

        $orden = OrdenServicio::findOrFail($id);

        foreach ($request->file('fotos') as $foto) {
            OrdenEvidencia::guardar($orden, $foto, $datos['tipo'], $datos['descripcion'] ?? null, $request->user());
        }

        $cantidad = count($request->file('fotos'));

        return back()->with('exito', $cantidad === 1 ? 'Foto guardada.' : $cantidad.' fotos guardadas.');
    }

    public function ver(int $id): StreamedResponse
    {
        $evidencia = OrdenEvidencia::findOrFail($id);
        $disco = Storage::disk('evidencias');

        abort_unless($disco->exists($evidencia->ruta), 404);

        $extension = $evidencia->mime === 'image/png' ? 'png' : ($evidencia->mime === 'image/webp' ? 'webp' : 'jpg');

        return $disco->response($evidencia->ruta, 'foto-'.$evidencia->id.'.'.$extension, [
            'Content-Type' => $evidencia->mime,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function destroy(int $id): RedirectResponse
    {
        OrdenEvidencia::findOrFail($id)->delete();

        return back()->with('exito', 'Foto quitada.');
    }
}
