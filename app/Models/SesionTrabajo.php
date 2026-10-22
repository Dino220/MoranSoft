<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tiempo que un técnico trabaja en una orden. Al cerrarla se calcula el costo de mano de obra
 * con el costo por hora que tenía el técnico al empezar.
 */
#[Fillable(['taller_id', 'orden_servicio_id', 'tecnico_id', 'inicio', 'fin', 'minutos', 'costo_hora',
    'costo_mano_obra', 'nota'])]
class SesionTrabajo extends Model
{
    use Auditable, PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'orden_sesiones_trabajo';

    protected function casts(): array
    {
        return [
            'inicio' => 'datetime',
            'fin' => 'datetime',
            'minutos' => 'integer',
            'costo_hora' => 'decimal:2',
            'costo_mano_obra' => 'decimal:2',
        ];
    }

    /**
     * Abre una sesión de trabajo. Un técnico solo puede tener una abierta a la vez.
     *
     * @throws DomainException
     */
    public static function iniciar(OrdenServicio $orden, Usuario $tecnico, ?string $nota = null): self
    {
        if (! in_array($orden->estado, [OrdenServicio::ESTADO_EN_DIAGNOSTICO, OrdenServicio::ESTADO_EN_REPARACION], true)) {
            throw new DomainException('Solo se trabaja en órdenes que están en diagnóstico o en reparación.');
        }

        if ($tecnico->taller_id !== $orden->taller_id) {
            throw new DomainException('El técnico pertenece a otro taller.');
        }

        if (static::abiertaDe($tecnico) !== null) {
            throw new DomainException('El técnico ya tiene una sesión de trabajo abierta. Debe finalizarla primero.');
        }

        return static::create([
            'taller_id' => $orden->taller_id,
            'orden_servicio_id' => $orden->id,
            'tecnico_id' => $tecnico->id,
            'inicio' => now(),
            'costo_hora' => (float) ($tecnico->costo_hora ?? 0),
            'nota' => $nota,
        ]);
    }

    /**
     * Sesión que el técnico tiene abierta, si la hay.
     */
    public static function abiertaDe(Usuario $tecnico): ?self
    {
        return static::withoutGlobalScopes()
            ->where('tecnico_id', $tecnico->id)
            ->whereNull('fin')
            ->first();
    }

    /**
     * Cierra la sesión y calcula los minutos y el costo de mano de obra.
     *
     * @throws DomainException
     */
    public function finalizar(?CarbonInterface $fin = null): void
    {
        if ($this->fin !== null) {
            throw new DomainException('La sesión ya está finalizada.');
        }

        $fin ??= now();

        if ($fin->lt($this->inicio)) {
            throw new DomainException('La hora de fin no puede ser anterior al inicio.');
        }

        $minutos = (int) round($this->inicio->diffInMinutes($fin));

        $this->forceFill([
            'fin' => $fin,
            'minutos' => $minutos,
            'costo_mano_obra' => round($minutos / 60 * (float) $this->costo_hora, 2),
        ])->save();
    }

    /**
     * @return BelongsTo<OrdenServicio, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'tecnico_id');
    }
}
