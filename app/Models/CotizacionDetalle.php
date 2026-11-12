<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\CalculaLinea;
use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['taller_id', 'cotizacion_id', 'servicio_id', 'tipo', 'descripcion', 'cantidad', 'precio_unitario',
    'mano_obra_incluida', 'descuento', 'iva_porcentaje'])]
class CotizacionDetalle extends Model
{
    use Auditable, CalculaLinea, PerteneceAUnTaller, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'cotizacion_detalles';

    protected static function booted(): void
    {
        static::saved(fn (CotizacionDetalle $detalle) => $detalle->cotizacion?->recalcularTotales());
        static::deleted(fn (CotizacionDetalle $detalle) => $detalle->cotizacion?->recalcularTotales());
    }

    /**
     * @return BelongsTo<Servicio, $this>
     */
    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    /**
     * @return BelongsTo<Cotizacion, $this>
     */
    public function cotizacion(): BelongsTo
    {
        return $this->belongsTo(Cotizacion::class);
    }
}
