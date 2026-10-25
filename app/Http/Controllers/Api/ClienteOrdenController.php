<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SeguimientoController;
use App\Models\OrdenServicio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Órdenes del cliente que inició sesión en la app. Solo ve las suyas y solo lo que le corresponde.
 * La orden se busca por id dentro de sus propias órdenes (no hay enlace automático de rutas).
 */
class ClienteOrdenController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $cuenta = $request->attributes->get('cuenta_cliente');

        $ordenes = OrdenServicio::query()
            ->where('cliente_id', $cuenta->cliente_id)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return response()->json([
            'ordenes' => $ordenes->map(fn (OrdenServicio $o) => ['id' => $o->id] + SeguimientoController::datos($o))->values(),
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $cuenta = $request->attributes->get('cuenta_cliente');

        $orden = OrdenServicio::query()->where('cliente_id', $cuenta->cliente_id)->findOrFail($id);

        return response()->json(['id' => $orden->id] + SeguimientoController::datos($orden));
    }
}
