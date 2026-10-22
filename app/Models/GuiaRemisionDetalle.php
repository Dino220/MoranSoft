<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Transferencia incluida en una guía de remisión. Una transferencia solo puede estar en una guía.
 */
#[Fillable(['taller_id', 'guia_remision_id', 'transferencia_inventario_id'])]
class GuiaRemisionDetalle extends Model
{
    use PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'guia_remision_detalles';

    /**
     * @return BelongsTo<GuiaRemision, $this>
     */
    public function guia(): BelongsTo
    {
        return $this->belongsTo(GuiaRemision::class, 'guia_remision_id');
    }

    /**
     * @return BelongsTo<TransferenciaInventario, $this>
     */
    public function transferencia(): BelongsTo
    {
        return $this->belongsTo(TransferenciaInventario::class, 'transferencia_inventario_id');
    }
}
