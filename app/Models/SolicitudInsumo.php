<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pedido de un técnico para cambiar, solo en su orden, la cantidad de un insumo que el taller
 * tiene definido. Si el propietario la aprueba, esa cantidad rige para esa orden y no cambia la lista base.
 */
#[Fillable(['taller_id', 'orden_servicio_id', 'producto_id', 'cantidad_prevista', 'cantidad_solicitada', 'motivo', 'solicitante_id',
    'estado', 'resuelta_por_id', 'resuelta_at', 'nota_resolucion'])]
class SolicitudInsumo extends Model
{
    use Auditable, PerteneceAUnTaller;

    public const PENDIENTE = 'PENDIENTE';

    public const APROBADA = 'APROBADA';

    public const RECHAZADA = 'RECHAZADA';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'solicitudes_insumo';

    protected function casts(): array
    {
        return [
            'cantidad_prevista' => 'decimal:2',
            'cantidad_solicitada' => 'decimal:2',
            'resuelta_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SolicitudInsumo $s) {
            $s->estado ??= self::PENDIENTE;
        });
    }

    /**
     * @throws DomainException
     */
    public function resolver(bool $aprobar, Usuario $usuario, ?string $nota = null): void
    {
        if ($this->estado !== self::PENDIENTE) {
            throw new DomainException('Esta solicitud ya fue resuelta.');
        }

        $this->update([
            'estado' => $aprobar ? self::APROBADA : self::RECHAZADA,
            'resuelta_por_id' => $usuario->id,
            'resuelta_at' => now(),
            'nota_resolucion' => $nota,
        ]);
    }

    /**
     * @return BelongsTo<OrdenServicio, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'solicitante_id');
    }
}
