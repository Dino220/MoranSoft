<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Database\Factories\EquipoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['taller_id', 'cliente_id', 'modelo_equipo_id', 'serie', 'color', 'pulgadas', 'observaciones'])]
class Equipo extends Model
{
    /** @use HasFactory<EquipoFactory> */
    use Auditable, HasFactory, PerteneceAUnTaller, SoftDeletes;

    /**
     * Get the client who owns this equipment.
     *
     * @return BelongsTo<Cliente, $this>
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * Get the model of this equipment.
     *
     * @return BelongsTo<ModeloEquipo, $this>
     */
    public function modelo(): BelongsTo
    {
        return $this->belongsTo(ModeloEquipo::class, 'modelo_equipo_id');
    }
}
