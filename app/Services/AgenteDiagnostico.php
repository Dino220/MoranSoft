<?php

namespace App\Services;

use App\Models\AgenteSugerencia;
use App\Models\Equipo;
use App\Models\ModeloEquipo;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\ReglaAgente;
use App\Models\Usuario;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Agente de diagnóstico basado en reglas: compara lo que describe el cliente (y el diagnóstico del técnico)
 * con los síntomas de cada regla y sugiere causas probables. La confianza es el porcentaje de síntomas
 * de la regla que aparecen en el texto. Cada sugerencia se guarda para que el técnico diga si fue útil.
 */
class AgenteDiagnostico
{
    /**
     * Sugerencias para una orden, de mayor a menor confianza. A igual confianza va primero la regla más prioritaria
     * (número de prioridad menor). Solo usa reglas activas, globales o del taller, y del tipo de equipo de la orden.
     *
     * @return Collection<int, array{sugerencia_id: int, regla_id: int, regla: string, causa_probable: string, accion_sugerida: string, producto_sugerido: ?string, confianza: float, coincidencias: array<int, string>}>
     */
    public function sugerir(OrdenServicio $orden, int $maximo = 5): Collection
    {
        $texto = ' '.$this->normalizar(trim($orden->falla_reportada.' '.$orden->diagnostico)).' ';
        $tipoEquipoId = $this->tipoEquipoDe($orden);

        $reglas = ReglaAgente::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('activo', true)
            ->where(fn ($consulta) => $consulta->whereNull('taller_id')->orWhere('taller_id', $orden->taller_id))
            ->where(fn ($consulta) => $consulta
                ->whereNull('tipo_equipo_id')
                ->when($tipoEquipoId, fn ($interna) => $interna->orWhere('tipo_equipo_id', $tipoEquipoId)))
            ->get();

        return $reglas
            ->map(function (ReglaAgente $regla) use ($texto) {
                $sintomas = array_values(array_filter(
                    (array) $regla->sintomas,
                    fn ($sintoma) => trim((string) $sintoma) !== ''
                ));

                $coinciden = array_values(array_filter(
                    $sintomas,
                    fn ($sintoma) => str_contains($texto, ' '.$this->normalizar((string) $sintoma).' ')
                ));

                if ($coinciden === []) {
                    return null;
                }

                return [
                    'regla' => $regla,
                    'confianza' => round(count($coinciden) / count($sintomas) * 100, 2),
                    'coincidencias' => $coinciden,
                ];
            })
            ->filter()
            ->sort(fn (array $a, array $b) => [$b['confianza'], $a['regla']->prioridad, $a['regla']->id]
                <=> [$a['confianza'], $b['regla']->prioridad, $b['regla']->id])
            ->take($maximo)
            ->values()
            ->map(function (array $fila) use ($orden) {
                /** @var ReglaAgente $regla */
                $regla = $fila['regla'];

                $sugerencia = AgenteSugerencia::withoutGlobalScopes()->updateOrCreate(
                    ['orden_servicio_id' => $orden->id, 'regla_id' => $regla->id],
                    ['taller_id' => $orden->taller_id, 'confianza' => $fila['confianza']],
                );

                return [
                    'sugerencia_id' => $sugerencia->id,
                    'regla_id' => $regla->id,
                    'regla' => $regla->nombre,
                    'causa_probable' => $regla->causa_probable,
                    'accion_sugerida' => $regla->accion_sugerida,
                    'producto_sugerido' => $regla->producto_sugerido_id === null
                        ? null
                        : Producto::withoutGlobalScopes()->find($regla->producto_sugerido_id)?->nombre,
                    'confianza' => $fila['confianza'],
                    'coincidencias' => $fila['coincidencias'],
                ];
            });
    }

    /**
     * El técnico dice si la sugerencia le sirvió.
     */
    public function valorar(AgenteSugerencia $sugerencia, bool $util, Usuario $usuario): void
    {
        $sugerencia->forceFill([
            'util' => $util,
            'valorada_por_usuario_id' => $usuario->id,
            'valorada_at' => now(),
        ])->save();
    }

    /**
     * Cuántas veces se sugirió cada regla en el taller y qué tan útil resultó.
     *
     * @return Collection<int, array{regla_id: int, regla: ?string, sugerencias: int, valoradas: int, utiles: int, tasa_utilidad: ?float}>
     */
    public function estadisticas(int $tallerId): Collection
    {
        return AgenteSugerencia::withoutGlobalScopes()
            ->where('taller_id', $tallerId)
            ->get()
            ->groupBy('regla_id')
            ->map(function (Collection $filas, $reglaId) {
                $valoradas = $filas->whereNotNull('util')->count();
                $utiles = $filas->where('util', true)->count();

                return [
                    'regla_id' => (int) $reglaId,
                    'regla' => ReglaAgente::withoutGlobalScopes()->find($reglaId)?->nombre,
                    'sugerencias' => $filas->count(),
                    'valoradas' => $valoradas,
                    'utiles' => $utiles,
                    'tasa_utilidad' => $valoradas > 0 ? round($utiles / $valoradas * 100, 2) : null,
                ];
            })
            ->sortByDesc('sugerencias')
            ->values();
    }

    /**
     * Pasa a minúsculas, quita tildes y signos, para comparar "Sin IMAGEN!" con "sin imagen".
     */
    private function normalizar(string $texto): string
    {
        $limpio = preg_replace('/[^a-z0-9]+/', ' ', Str::ascii(mb_strtolower($texto)));

        return trim((string) $limpio);
    }

    private function tipoEquipoDe(OrdenServicio $orden): ?int
    {
        $equipo = Equipo::withoutGlobalScopes()->find($orden->equipo_id);

        if ($equipo?->modelo_equipo_id === null) {
            return null;
        }

        $tipo = ModeloEquipo::withoutGlobalScopes()->find($equipo->modelo_equipo_id)?->tipo_equipo_id;

        return $tipo === null ? null : (int) $tipo;
    }
}
