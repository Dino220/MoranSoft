<?php

namespace App\Http\Controllers;

use App\Models\Taller;
use App\Services\CompresorImagen;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Datos de la empresa y su logo, que salen en el menú y en los comprobantes.
 */
class EmpresaWebController extends Controller
{
    public function edit(Request $request): View
    {
        return view('empresa.edit', ['taller' => Taller::findOrFail($request->user()->taller_id)]);
    }

    public function update(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'razon_social' => ['nullable', 'string', 'max:200'],
            'ruc' => ['nullable', 'string', 'max:13'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'quitar_logo' => ['nullable', 'boolean'],
            'cotizacion_condiciones' => ['nullable', 'string', 'max:2000'],
        ], [
            'logo.mimes' => 'El logo debe ser PNG, JPG o WEBP.',
            'logo.max' => 'El logo puede pesar hasta 5 MB.',
        ]);

        $taller = Taller::findOrFail($request->user()->taller_id);
        $disco = Storage::disk('marca');
        $cambios = collect($datos)->except(['logo', 'quitar_logo', 'cotizacion_condiciones'])->all();
        $cambios['configuracion'] = array_merge($taller->configuracion ?? [], ['cotizacion_condiciones' => $datos['cotizacion_condiciones'] ?? null]);

        if ($request->hasFile('logo')) {
            $archivo = $request->file('logo');
            $conTransparencia = in_array($archivo->getMimeType(), ['image/png', 'image/webp'], true);
            $reducido = app(CompresorImagen::class)->comprimir($archivo->getRealPath(), 600, 85, $conTransparencia);

            $ruta = "talleres/{$taller->id}/logo-".Str::random(8).'.'.($reducido['extension'] ?? $archivo->getClientOriginalExtension());

            if ($reducido !== null) {
                $disco->put($ruta, $reducido['contenido']);
            } else {
                $disco->putFileAs("talleres/{$taller->id}", $archivo, basename($ruta));
            }

            if ($taller->logo_ruta !== null) {
                $disco->delete($taller->logo_ruta);
            }

            $cambios['logo_ruta'] = $ruta;
        } elseif ($request->boolean('quitar_logo') && $taller->logo_ruta !== null) {
            $disco->delete($taller->logo_ruta);
            $cambios['logo_ruta'] = null;
        }

        $taller->update($cambios);

        return redirect()->route('empresa.edit')->with('exito', 'Datos de la empresa guardados.');
    }

    /** El logo es público porque sale en el comprobante y en la página de seguimiento. */
    public function logo(int $id): StreamedResponse
    {
        $taller = Taller::query()->whereKey($id)->whereNotNull('logo_ruta')->firstOrFail();
        $disco = Storage::disk('marca');

        abort_unless($disco->exists($taller->logo_ruta), 404);

        return $disco->response($taller->logo_ruta, null, ['Cache-Control' => 'public, max-age=604800']);
    }
}
