<?php

namespace App\Http\Middleware;

use App\Models\ClienteToken;
use App\Models\CuentaCliente;
use App\Support\TallerActual;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autentica al cliente de la app móvil con su token y fija el taller de su cuenta.
 */
class AutenticarCliente
{
    public function handle(Request $request, Closure $next): Response
    {
        $plano = $request->bearerToken();
        $token = $plano ? ClienteToken::buscar($plano) : null;
        $cuenta = $token === null ? null : CuentaCliente::query()->find($token->cuenta_cliente_id);
        $cliente = $cuenta?->cliente;

        if ($cuenta === null || ! $cuenta->activo || $cliente === null || $cliente->trashed() || ! $cliente->activo) {
            return response()->json(['mensaje' => 'No autenticado.'], 401);
        }

        if ($token->ultimo_uso_at === null || $token->ultimo_uso_at->lt(now()->subMinute())) {
            $token->forceFill(['ultimo_uso_at' => now()])->save();
        }

        $request->attributes->set('cuenta_cliente', $cuenta);
        $request->attributes->set('cliente_token', $token);
        TallerActual::establecer($cliente->taller_id);

        try {
            return $next($request);
        } finally {
            TallerActual::limpiar();
        }
    }
}
