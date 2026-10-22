<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrdenNota;
use App\Models\OrdenServicio;
use App\Models\SesionTrabajo;
use App\Models\Usuario;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Órdenes para la app móvil. Un técnico ve las que tiene asignadas; quien puede asignar técnicos ve las del taller.
 * No se usa el enlace automático de rutas: la orden se busca después de fijar el taller de la petición.
 */
class OrdenController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $usuario = $request->user();

        $ordenes = OrdenServicio::query()
            ->with('cliente')
            ->whereNotIn('estado', [OrdenServicio::ESTADO_ENTREGADO, OrdenServicio::ESTADO_CANCELADO])
            ->when(! $usuario->tienePermiso('ordenes.asignar'), fn ($q) => $q->where('tecnico_id', $usuario->id))
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return response()->json(['ordenes' => $ordenes->map(fn (OrdenServicio $o) => $this->resumen($o))->values()]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $orden = $this->buscar($request->user(), $id);

        $notas = $orden->notas()->latest('id')->limit(50)->get()->map(fn (OrdenNota $n) => [
            'id' => $n->id,
            'tipo' => $n->tipo,
            'texto' => $n->texto,
            'usuario_id' => $n->usuario_id,
            'fecha' => $n->created_at?->toIso8601String(),
        ])->values();

        return response()->json($this->resumen($orden) + [
            'diagnostico' => $orden->diagnostico,
            'transiciones' => OrdenServicio::TRANSICIONES[$orden->estado] ?? [],
            'notas' => $notas,
        ]);
    }

    public function cambiarEstado(Request $request, int $id): JsonResponse
    {
        $datos = $request->validate([
            'estado' => ['required', 'string', Rule::in(array_keys(OrdenServicio::ESTADOS_TEXTO))],
            'comentario' => ['nullable', 'string', 'max:500'],
        ]);

        $orden = $this->buscar($request->user(), $id);

        return $this->intentar(function () use ($orden, $datos, $request) {
            $orden->cambiarEstado($datos['estado'], $request->user(), $datos['comentario'] ?? null);

            return response()->json($this->resumen($orden->fresh('cliente')));
        });
    }

    public function agregarNota(Request $request, int $id): JsonResponse
    {
        $datos = $request->validate([
            'texto' => ['required', 'string', 'max:2000'],
            'tipo' => ['nullable', 'string', Rule::in(OrdenNota::TIPOS)],
        ]);

        $orden = $this->buscar($request->user(), $id);

        return $this->intentar(function () use ($orden, $datos, $request) {
            $nota = $orden->agregarNota($request->user(), $datos['texto'], $datos['tipo'] ?? OrdenNota::TIPO_TECNICA);

            return response()->json(['id' => $nota->id, 'tipo' => $nota->tipo, 'texto' => $nota->texto], 201);
        });
    }

    public function iniciarSesion(Request $request, int $id): JsonResponse
    {
        $datos = $request->validate(['nota' => ['nullable', 'string', 'max:500']]);
        $orden = $this->buscar($request->user(), $id);

        return $this->intentar(function () use ($orden, $datos, $request) {
            $sesion = SesionTrabajo::iniciar($orden, $request->user(), $datos['nota'] ?? null);

            return response()->json(['sesion_id' => $sesion->id, 'inicio' => $sesion->inicio->toIso8601String()], 201);
        });
    }

    public function finalizarSesion(Request $request): JsonResponse
    {
        $sesion = SesionTrabajo::abiertaDe($request->user());

        if ($sesion === null) {
            return response()->json(['mensaje' => 'No tiene una sesión de trabajo abierta.'], 422);
        }

        return $this->intentar(function () use ($sesion) {
            $sesion->finalizar();

            return response()->json(['sesion_id' => $sesion->id, 'minutos' => $sesion->minutos]);
        });
    }

    private function buscar(Usuario $usuario, int $id): OrdenServicio
    {
        $consulta = OrdenServicio::query()->with('cliente');

        if (! $usuario->tienePermiso('ordenes.asignar')) {
            $consulta->where('tecnico_id', $usuario->id);
        }

        return $consulta->findOrFail($id);
    }

    private function intentar(callable $accion): JsonResponse
    {
        try {
            return $accion();
        } catch (DomainException $e) {
            return response()->json(['mensaje' => $e->getMessage()], 422);
        }
    }

    /** @return array<string, mixed> */
    private function resumen(OrdenServicio $orden): array
    {
        return [
            'id' => $orden->id,
            'numero' => $orden->numero,
            'estado' => $orden->estado,
            'estado_texto' => OrdenServicio::ESTADOS_TEXTO[$orden->estado] ?? $orden->estado,
            'prioridad' => $orden->prioridad,
            'falla_reportada' => $orden->falla_reportada,
            'tecnico_id' => $orden->tecnico_id,
            'cliente' => $orden->cliente === null ? null : [
                'nombre' => trim($orden->cliente->nombres.' '.$orden->cliente->apellidos),
                'telefono' => $orden->cliente->telefono,
            ],
        ];
    }
}
