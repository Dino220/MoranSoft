<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de una requisición. Al aprobarse queda ligada a la línea de la orden que se creó.
 */
#[Fillable(['taller_id', 'requisicion_id', 'producto_id', 'cantidad', 'orden_detalle_id'])]
class RequisicionDetalle extends Model
{
    use PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'requisicion_detalles';

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Requisicion, $this>
     */
    public function requisicion(): BelongsTo
    {
        return $this->belongsTo(Requisicion::class);
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
