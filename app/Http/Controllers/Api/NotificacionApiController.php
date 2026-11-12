<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DispositivoPush;
use App\Models\Notificacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Bandeja de avisos de la app móvil. Sirve tanto al cliente (token de cliente) como al personal (token del taller):
 * cada quien ve solo lo suyo.
 */
class NotificacionApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $avisos = $this->propias($request)->latest('id')->limit(50)->get();

        return response()->json([
            'no_leidas' => $this->propias($request)->whereNull('leida_at')->count(),
            'notificaciones' => $avisos->map(fn (Notificacion $n) => [
                'id' => $n->id,
                'tipo' => $n->tipo,
                'titulo' => $n->titulo,
                'mensaje' => $n->mensaje,
                'orden_id' => $n->orden_servicio_id,
                'leida' => $n->leida_at !== null,
                'fecha' => $n->created_at->toIso8601String(),
            ])->values(),
        ]);
    }

    public function contador(Request $request): JsonResponse
    {
        return response()->json(['no_leidas' => $this->propias($request)->whereNull('leida_at')->count()]);
    }

    public function leer(Request $request, int $id): JsonResponse
    {
        $this->propias($request)->whereKey($id)->firstOrFail()->forceFill(['leida_at' => now()])->save();

        return response()->json(['ok' => true]);
    }

    public function leerTodas(Request $request): JsonResponse
    {
        $this->propias($request)->whereNull('leida_at')->update(['leida_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function registrarDispositivo(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'token' => ['required', 'string', 'max:400'],
            'plataforma' => ['nullable', 'string', 'max:20'],
        ]);

        $cuenta = $request->attributes->get('cuenta_cliente');
        $usuario = $cuenta ? null : $request->user();

        DispositivoPush::withoutGlobalScopes()->updateOrCreate(
            ['token' => $datos['token']],
            [
                'taller_id' => $cuenta ? $cuenta->cliente->taller_id : $usuario->taller_id,
                'cliente_id' => $cuenta?->cliente_id,
                'usuario_id' => $usuario?->id,
                'plataforma' => $datos['plataforma'] ?? null,
                'ultimo_uso_at' => now(),
            ],
        );

        return response()->json(['ok' => true]);
    }

    public function quitarDispositivo(Request $request): JsonResponse
    {
        $datos = $request->validate(['token' => ['required', 'string', 'max:400']]);
        $cuenta = $request->attributes->get('cuenta_cliente');

        DispositivoPush::withoutGlobalScopes()
            ->where('token', $datos['token'])
            ->when($cuenta, fn ($q) => $q->where('cliente_id', $cuenta->cliente_id), fn ($q) => $q->where('usuario_id', $request->user()->id))
            ->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * @return Builder<Notificacion>
     */
    private function propias(Request $request): Builder
    {
        $cuenta = $request->attributes->get('cuenta_cliente');

        return $cuenta
            ? Notificacion::query()->where('cliente_id', $cuenta->cliente_id)
            : Notificacion::query()->where('usuario_id', $request->user()->id);
    }
}
