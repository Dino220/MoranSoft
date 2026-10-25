<?php

namespace App\Http\Controllers;

use App\Models\Equipo;
use App\Models\Marca;
use App\Models\ModeloEquipo;
use App\Models\OrdenEstado;
use App\Models\OrdenServicio;
use App\Models\TipoEquipo;
use Illuminate\Http\JsonResponse;

/**
 * Estado de una orden para el cliente, sin iniciar sesión. El código de seguimiento es largo y aleatorio.
 * Solo muestra lo que le sirve al cliente: no incluye precios, técnicos ni comentarios internos.
 */
class SeguimientoController extends Controller
{
    public function __invoke(string $token): JsonResponse
    {
        $orden = OrdenServicio::withoutGlobalScopes()->where('token_seguimiento', $token)->first();

        if ($orden === null) {
            return response()->json(['mensaje' => 'No encontramos una orden con ese código.'], 404);
        }

        return response()->json(self::datos($orden));
    }

    /**
     * Lo que el cliente puede ver de su orden. También lo usa la API de la cuenta del cliente.
     *
     * @return array<string, mixed>
     */
    public static function datos(OrdenServicio $orden): array
    {
        $equipo = Equipo::withoutGlobalScopes()->withTrashed()->find($orden->equipo_id);
        $modelo = $equipo?->modelo_equipo_id === null ? null : ModeloEquipo::withoutGlobalScopes()->find($equipo->modelo_equipo_id);
        $marca = $modelo === null ? null : Marca::withoutGlobalScopes()->find($modelo->marca_id);
        $tipo = $modelo === null ? null : TipoEquipo::withoutGlobalScopes()->find($modelo->tipo_equipo_id);

        $historial = OrdenEstado::query()
            ->where('orden_servicio_id', $orden->id)
            ->orderBy('id')
            ->get()
            ->map(fn (OrdenEstado $cambio) => [
                'estado' => $cambio->estado_nuevo,
                'estado_texto' => OrdenServicio::ESTADOS_TEXTO[$cambio->estado_nuevo] ?? $cambio->estado_nuevo,
                'fecha' => $cambio->fecha?->toIso8601String(),
            ])
            ->values();

        return [
            'numero' => $orden->numero,
            'estado' => $orden->estado,
            'estado_texto' => OrdenServicio::ESTADOS_TEXTO[$orden->estado] ?? $orden->estado,
            'equipo' => [
                'tipo' => $tipo?->nombre,
                'marca' => $marca?->nombre,
                'modelo' => $modelo?->nombre,
            ],
            'recibido_el' => $orden->created_at?->toIso8601String(),
            'fecha_estimada' => $orden->fecha_estimada?->toDateString(),
            'entregado_el' => $orden->fecha_entrega?->toIso8601String(),
            'garantia_hasta' => $orden->garantia_hasta?->toDateString(),
            'historial' => $historial,
        ];
    }
}
