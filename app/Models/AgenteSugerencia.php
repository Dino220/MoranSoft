<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sugerencia que el agente hizo para una orden, con la valoración del técnico (útil o no).
 */
#[Fillable(['taller_id', 'orden_servicio_id', 'regla_id', 'confianza', 'util', 'valorada_por_usuario_id',
    'valorada_at'])]
class AgenteSugerencia extends Model
{
    use PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'agente_sugerencias';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'confianza' => 'decimal:2',
            'util' => 'boolean',
            'valorada_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ReglaAgente, $this>
     */
    public function regla(): BelongsTo
    {
        return $this->belongsTo(ReglaAgente::class, 'regla_id');
    }

    /**
     * @return BelongsTo<OrdenServicio, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }
}
