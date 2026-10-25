<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\ClienteToken;
use App\Models\CuentaCliente;
use App\Models\OrdenServicio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ClienteAuthController extends Controller
{
    /**
     * Crea la cuenta del cliente. Para demostrar que es el dueño del equipo se pide el código
     * de seguimiento de cualquiera de sus órdenes; la cuenta queda ligada a ese cliente.
     */
    public function registro(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:64'],
            'email' => ['required', 'string', 'email', 'max:100', 'unique:cuentas_cliente,email'],
            'password' => ['required', 'string', Password::min(8)],
            'dispositivo' => ['nullable', 'string', 'max:100'],
        ]);

        $orden = OrdenServicio::withoutGlobalScopes()->where('token_seguimiento', trim($datos['codigo']))->first();
        $cliente = $orden === null ? null : Cliente::withoutGlobalScopes()->whereNull('deleted_at')->find($orden->cliente_id);

        if ($cliente === null) {
            return response()->json(['mensaje' => 'No encontramos una orden con ese código.'], 404);
        }

        if (CuentaCliente::query()->where('cliente_id', $cliente->id)->exists()) {
            return response()->json(['mensaje' => 'Ya existe una cuenta para este cliente. Inicie sesión.'], 422);
        }

        $cuenta = CuentaCliente::create([
            'cliente_id' => $cliente->id,
            'email' => mb_strtolower($datos['email']),
            'password' => $datos['password'],
        ]);

        return $this->conSesion($cuenta, $cliente, $datos['dispositivo'] ?? 'app-movil', 201);
    }

    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'dispositivo' => ['nullable', 'string', 'max:100'],
        ]);

        $cuenta = CuentaCliente::query()->where('email', mb_strtolower($datos['email']))->first();

        if ($cuenta?->estaBloqueada()) {
            return response()->json(['mensaje' => 'Cuenta bloqueada temporalmente por intentos fallidos. Intente más tarde.'], 423);
        }

        if ($cuenta === null || ! Hash::check($datos['password'], $cuenta->password)) {
            $cuenta?->registrarIntentoFallido();

            return response()->json(['mensaje' => 'Correo o contraseña incorrectos.'], 401);
        }

        $cliente = $cuenta->cliente;

        if (! $cuenta->activo || $cliente === null || $cliente->trashed() || ! $cliente->activo) {
            return response()->json(['mensaje' => 'Esta cuenta está desactivada. Contacte al taller.'], 403);
        }

        $cuenta->registrarAcceso();

        return $this->conSesion($cuenta, $cliente, $datos['dispositivo'] ?? 'app-movil');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->attributes->get('cliente_token')->revocar();

        return response()->json(['mensaje' => 'Sesión cerrada.']);
    }

    public function me(Request $request): JsonResponse
    {
        $cuenta = $request->attributes->get('cuenta_cliente');

        return response()->json($this->perfil($cuenta, $cuenta->cliente));
    }

    private function conSesion(CuentaCliente $cuenta, Cliente $cliente, string $dispositivo, int $status = 200): JsonResponse
    {
        [, $plano] = ClienteToken::emitir($cuenta, $dispositivo);

        return response()->json([
            'token' => $plano,
            'tipo' => 'Bearer',
            'cliente' => $this->perfil($cuenta, $cliente),
        ], $status);
    }

    /** @return array<string, mixed> */
    private function perfil(CuentaCliente $cuenta, Cliente $cliente): array
    {
        return [
            'nombre' => trim($cliente->nombres.' '.$cliente->apellidos),
            'email' => $cuenta->email,
        ];
    }
}
