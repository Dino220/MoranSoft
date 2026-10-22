<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use App\Models\Usuario;
use App\Support\TallerActual;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autentica las peticiones de la app móvil con el token de portador y fija el taller de la petición.
 */
class AutenticarToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plano = $request->bearerToken();
        $token = $plano ? ApiToken::buscar($plano) : null;

        $usuario = $token === null ? null : Usuario::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->find($token->usuario_id);

        if ($usuario === null || ! $usuario->activo) {
            return response()->json(['mensaje' => 'No autenticado.'], 401);
        }

        if ($token->ultimo_uso_at === null || $token->ultimo_uso_at->lt(now()->subMinute())) {
            $token->forceFill(['ultimo_uso_at' => now()])->save();
        }

        Auth::setUser($usuario);
        $request->setUserResolver(fn () => $usuario);
        $request->attributes->set('api_token', $token);
        TallerActual::establecer($usuario->taller_id);

        try {
            return $next($request);
        } finally {
            TallerActual::limpiar();
        }
    }
}
