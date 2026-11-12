<?php

namespace App\Services;

use App\Models\AbandonoEquipo;
use App\Models\AbandonoRepuesto;
use App\Models\OrdenEstado;
use App\Models\OrdenNota;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Equipos que el cliente no retira. Un equipo cuenta como "sin retirar" cuando está en LISTO (reparado,
 * esperando al cliente) o en ESPERANDO_APROBACION (diagnosticado y el cliente no responde), contando
 * los días desde que entró a ese estado. Pasado el plazo del taller se cobra bodegaje por día de exceso;
 * si el taller lo declara abandonado se desarma (repuestos al inventario) y al final se da de baja como chatarra.
 */
class EquiposNoRetirados
{
    public const ESTADOS_SIN_RETIRAR = [OrdenServicio::ESTADO_LISTO, OrdenServicio::ESTADO_ESPERANDO_APROBACION];

    public const DIAS_DE_AVISO = 7;

    /**
     * @return Collection<int, array<string, mixed>> de más días de exceso a menos
     */
    public function pendientes(Taller $taller, ?int $sucursalId = null): Collection
    {
        $limite = (int) (new ParametrosTaller)->obtener($taller, 'dias_para_retirar');
        $tarifa = (float) (new ParametrosTaller)->obtener($taller, 'bodegaje_diario');

        $ordenes = OrdenServicio::query()
            ->whereIn('estado', self::ESTADOS_SIN_RETIRAR)
            ->whereDoesntHave('abandono')
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->with(['cliente', 'sucursal', 'equipo.modelo.marca'])
            ->get();

        $desde = $this->fechasDeEstado($ordenes);

        return $ordenes
            ->map(function (OrdenServicio $o) use ($desde, $limite, $tarifa) {
                $dias = (int) floor($desde[$o->id]->diffInDays(now(), true));
                $exceso = max(0, $dias - $limite);

                return [
                    'orden' => $o,
                    'estado' => $o->estado,
                    'desde' => $desde[$o->id],
                    'dias' => $dias,
                    'limite' => $limite,
                    'exceso' => $exceso,
                    'bodegaje' => round($exceso * $tarifa, 2),
                    'nivel' => $exceso > 0 ? 'vencido' : ($dias >= $limite - self::DIAS_DE_AVISO ? 'por_vencer' : 'normal'),
                ];
            })
            ->filter(fn (array $f) => $f['nivel'] !== 'normal')
            ->sortByDesc('dias')
            ->values();
    }

    /**
     * Declara el equipo como abandonado. Solo si ya pasó el plazo de retiro.
     *
     * @throws DomainException
     */
    public function declarar(OrdenServicio $orden, Usuario $usuario, ?string $notas = null): AbandonoEquipo
    {
        $taller = Taller::findOrFail($orden->taller_id);
        $fila = $this->pendientes($taller)->first(fn (array $f) => $f['orden']->id === $orden->id);

        if ($fila === null || $fila['nivel'] !== 'vencido') {
            throw new DomainException('El equipo todavía está dentro del plazo de retiro.');
        }

        return DB::transaction(function () use ($orden, $usuario, $notas, $fila) {
            $abandono = AbandonoEquipo::create([
                'taller_id' => $orden->taller_id,
                'sucursal_id' => $orden->sucursal_id,
                'orden_servicio_id' => $orden->id,
                'estado' => AbandonoEquipo::EN_BODEGA,
                'declarado_por_id' => $usuario->id,
                'fecha_declaracion' => now(),
                'dias_sin_retirar' => $fila['dias'],
                'bodegaje_adeudado' => $fila['bodegaje'],
                'notas' => $notas,
            ]);

            $orden->agregarNota($usuario, "Equipo declarado abandonado tras {$fila['dias']} días sin retirar (bodegaje adeudado \${$fila['bodegaje']}).", OrdenNota::TIPO_TECNICA);

            return $abandono;
        });
    }

    /**
     * Recupera repuestos del equipo abandonado y los ingresa al inventario a costo simbólico.
     *
     * @param  array<int, array{producto_id: int, cantidad: float}>  $repuestos
     *
     * @throws DomainException
     */
    public function desarmar(AbandonoEquipo $abandono, array $repuestos, Usuario $usuario): void
    {
        if ($abandono->estado === AbandonoEquipo::CHATARRA) {
            throw new DomainException('El equipo ya fue dado de baja como chatarra.');
        }

        $repuestos = array_values(array_filter($repuestos, fn ($r) => (float) ($r['cantidad'] ?? 0) > 0));

        if ($repuestos === []) {
            throw new DomainException('Indique al menos un repuesto recuperado con su cantidad.');
        }

        $orden = $abandono->orden()->withoutGlobalScopes()->firstOrFail();
        $motivo = 'Equipo abandonado, orden '.$orden->numero;

        DB::transaction(function () use ($abandono, $repuestos, $usuario, $motivo) {
            foreach ($repuestos as $r) {
                $producto = Producto::findOrFail((int) $r['producto_id']);
                $sucursal = $abandono->sucursal_id ? Sucursal::findOrFail($abandono->sucursal_id) : null;
                $lote = app(Inventario::class)->registrarAbandono($sucursal, $producto, (float) $r['cantidad'], $usuario, $motivo);

                AbandonoRepuesto::create([
                    'taller_id' => $abandono->taller_id,
                    'abandono_id' => $abandono->id,
                    'producto_id' => $producto->id,
                    'cantidad' => (float) $r['cantidad'],
                    'lote_id' => $lote->id,
                ]);
            }

            $abandono->update(['estado' => AbandonoEquipo::DESARMADO, 'fecha_desarme' => $abandono->fecha_desarme ?? now()]);
        });
    }

    /**
     * Baja final: lo que quedó del equipo se manda a chatarra y la orden se cierra como cancelada.
     *
     * @throws DomainException
     */
    public function darDeBaja(AbandonoEquipo $abandono, Usuario $usuario, ?float $valorChatarra = null): void
    {
        if ($abandono->estado === AbandonoEquipo::CHATARRA) {
            throw new DomainException('El equipo ya fue dado de baja como chatarra.');
        }

        DB::transaction(function () use ($abandono, $usuario, $valorChatarra) {
            $abandono->update([
                'estado' => AbandonoEquipo::CHATARRA,
                'fecha_chatarra' => now(),
                'valor_chatarra' => $valorChatarra,
            ]);

            $orden = $abandono->orden()->withoutGlobalScopes()->firstOrFail();
            $anterior = $orden->estado;
            $orden->estado = OrdenServicio::ESTADO_CANCELADO;
            $orden->save();

            OrdenEstado::create([
                'orden_servicio_id' => $orden->id,
                'estado_anterior' => $anterior,
                'estado_nuevo' => OrdenServicio::ESTADO_CANCELADO,
                'usuario_id' => $usuario->id,
                'comentario' => 'Equipo abandonado: dado de baja como chatarra.',
            ]);
        });
    }

    /**
     * Fecha en que cada orden entró a su estado actual (la última vez); si no hay historial, la de creación.
     *
     * @param  Collection<int, OrdenServicio>  $ordenes
     * @return array<int, Carbon>
     */
    private function fechasDeEstado(Collection $ordenes): array
    {
        $historial = OrdenEstado::query()
            ->whereIn('orden_servicio_id', $ordenes->pluck('id'))
            ->orderBy('fecha')->orderBy('id')
            ->get()
            ->groupBy('orden_servicio_id');

        $fechas = [];
        foreach ($ordenes as $o) {
            $ultimo = ($historial[$o->id] ?? collect())->where('estado_nuevo', $o->estado)->last();
            $fechas[$o->id] = $ultimo?->fecha ?? $o->created_at;
        }

        return $fechas;
    }
}
