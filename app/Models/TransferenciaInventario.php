<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Traslado de un producto entre dos sucursales del mismo taller. Solo escritura:
 * el detalle por lote queda en el kardex (movimientos_inventario).
 */
#[Fillable(['taller_id', 'sucursal_origen_id', 'sucursal_destino_id', 'producto_id', 'cantidad',
    'motivo', 'usuario_id', 'fecha'])]
class TransferenciaInventario extends Model
{
    use PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'transferencias_inventario';

    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Una transferencia no se puede modificar.'));
        static::deleting(fn () => throw new LogicException('Una transferencia no se puede eliminar.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'fecha' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Sucursal, $this>
     */
    public function origen(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_origen_id');
    }

    /**
     * @return BelongsTo<Sucursal, $this>
     */
    public function destino(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_destino_id');
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
