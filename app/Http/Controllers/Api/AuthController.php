<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Auditoria;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'dispositivo' => ['nullable', 'string', 'max:100'],
        ]);

        $usuario = Usuario::query()->where('email', $datos['email'])->first();

        if ($usuario?->estaBloqueado()) {
            return response()->json(['mensaje' => 'Cuenta bloqueada temporalmente por intentos fallidos. Intente más tarde.'], 423);
        }

        if ($usuario === null || ! Hash::check($datos['password'], $usuario->password)) {
            $usuario?->registrarIntentoFallido();

            return response()->json(['mensaje' => 'Credenciales incorrectas.'], 401);
        }

        if (! $usuario->activo) {
            return response()->json(['mensaje' => 'Esta cuenta está desactivada. Contacte al administrador.'], 403);
        }

        $usuario->registrarAcceso();
        Auditoria::registrar('LOGIN', $usuario, 'API móvil');

        [, $plano] = ApiToken::emitir($usuario, $datos['dispositivo'] ?? 'app-movil');

        return response()->json([
            'token' => $plano,
            'tipo' => 'Bearer',
            'usuario' => $this->usuario($usuario),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->attributes->get('api_token')->revocar();
        Auditoria::registrar('LOGOUT', $request->user(), 'API móvil');

        return response()->json(['mensaje' => 'Sesión cerrada.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($this->usuario($request->user()));
    }

    /** @return array<string, mixed> */
    private function usuario(Usuario $usuario): array
    {
        return [
            'id' => $usuario->id,
            'nombres' => $usuario->nombres,
            'apellidos' => $usuario->apellidos,
            'email' => $usuario->email,
            'rol' => $usuario->rol?->nombre,
            'taller_id' => $usuario->taller_id,
        ];
    }
}
