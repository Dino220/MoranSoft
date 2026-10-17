<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Revisión de recepción de una orden: qué elementos trajo el cliente y su observación.
 */
#[Fillable(['taller_id', 'orden_servicio_id', 'nombre', 'presente', 'observacion'])]
class OrdenChecklist extends Model
{
    use Auditable, PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'orden_checklist';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'presente' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<OrdenServicio, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }
}
