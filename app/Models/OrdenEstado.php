<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Historial de estados de una orden. Solo escritura: no se edita ni se borra.
 */
#[Fillable(['orden_servicio_id', 'estado_anterior', 'estado_nuevo', 'usuario_id', 'comentario', 'fecha'])]
class OrdenEstado extends Model
{
    protected $table = 'orden_estados';

    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('El historial de estados no se puede modificar.'));
        static::deleting(fn () => throw new LogicException('El historial de estados no se puede eliminar.'));
    }

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}
