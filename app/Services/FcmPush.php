<?php

namespace App\Services;

use App\Models\DispositivoPush;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Envío de notificaciones push con Firebase Cloud Messaging (API HTTP v1).
 * Se activa solo si hay un proyecto y un archivo de cuenta de servicio configurados (FCM_PROJECT_ID y FCM_CREDENTIALS).
 * Sin eso no hace nada: los avisos quedan igual en la bandeja de la app.
 */
class FcmPush
{
    public function configurado(): bool
    {
        $ruta = (string) config('services.fcm.credentials');

        return (string) config('services.fcm.project_id') !== '' && $ruta !== '' && is_file($ruta);
    }

    /**
     * Envía el aviso a los dispositivos indicados. Devuelve cuántos lo recibieron.
     * Los tokens que Firebase marca como inexistentes se borran.
     *
     * @param  iterable<int, DispositivoPush>  $dispositivos
     * @param  array<string, string>  $datos
     */
    public function enviar(iterable $dispositivos, string $titulo, string $mensaje, array $datos = []): int
    {
        if (! $this->configurado()) {
            return 0;
        }

        try {
            $acceso = $this->tokenDeAcceso();
        } catch (Throwable $e) {
            Log::warning('FCM: no se pudo obtener el token de acceso: '.$e->getMessage());

            return 0;
        }

        $proyecto = config('services.fcm.project_id');
        $enviados = 0;

        foreach ($dispositivos as $dispositivo) {
            $respuesta = Http::withToken($acceso)->timeout(10)->post("https://fcm.googleapis.com/v1/projects/{$proyecto}/messages:send", [
                'message' => [
                    'token' => $dispositivo->token,
                    'notification' => ['title' => $titulo, 'body' => mb_substr($mensaje, 0, 240)],
                    'data' => array_map('strval', $datos),
                ],
            ]);

            if ($respuesta->successful()) {
                $enviados++;
            } elseif (in_array($respuesta->status(), [400, 404], true) && str_contains($respuesta->body(), 'UNREGISTERED')) {
                $dispositivo->delete();
            } else {
                Log::warning('FCM: respuesta '.$respuesta->status().' al enviar a un dispositivo.');
            }
        }

        return $enviados;
    }

    /**
     * Token OAuth2 de la cuenta de servicio (JWT firmado con RS256), guardado en caché hasta poco antes de vencer.
     */
    private function tokenDeAcceso(): string
    {
        return Cache::remember('fcm_access_token', 3000, function () {
            $cuenta = json_decode((string) file_get_contents((string) config('services.fcm.credentials')), true);

            if (! is_array($cuenta) || empty($cuenta['client_email']) || empty($cuenta['private_key'])) {
                throw new RuntimeException('El archivo de credenciales de Firebase no es válido.');
            }

            $b64 = fn (string $d) => rtrim(strtr(base64_encode($d), '+/', '-_'), '=');
            $ahora = time();
            $carga = $b64((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$b64((string) json_encode([
                'iss' => $cuenta['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $ahora,
                'exp' => $ahora + 3600,
            ]));

            if (! openssl_sign($carga, $firma, $cuenta['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('No se pudo firmar la solicitud a Google.');
            }

            $respuesta = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $carga.'.'.$b64($firma),
            ]);

            if (! $respuesta->successful() || empty($respuesta->json('access_token'))) {
                throw new RuntimeException('Google rechazó las credenciales (HTTP '.$respuesta->status().').');
            }

            return (string) $respuesta->json('access_token');
        });
    }
}
