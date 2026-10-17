<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\CalculaLinea;
use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['taller_id', 'orden_servicio_id', 'tipo', 'descripcion', 'cantidad', 'precio_unitario',
    'descuento', 'iva_porcentaje', 'producto_id'])]
class OrdenDetalle extends Model
{
    use Auditable, CalculaLinea, PerteneceAUnTaller, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'orden_detalles';

    protected static function booted(): void
    {
        static::saved(fn (OrdenDetalle $detalle) => $detalle->orden?->recalcularTotales());
        static::deleted(fn (OrdenDetalle $detalle) => $detalle->orden?->recalcularTotales());
    }

    /**
     * @return BelongsTo<OrdenServicio, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }
}
