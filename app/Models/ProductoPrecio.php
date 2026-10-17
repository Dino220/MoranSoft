<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Historial de precios de venta. Solo escritura.
 */
#[Fillable(['taller_id', 'producto_id', 'precio_venta', 'vigente_desde', 'usuario_id', 'motivo'])]
class ProductoPrecio extends Model
{
    use PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'producto_precios';

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('El historial de precios no se puede modificar.'));
        static::deleting(fn () => throw new LogicException('El historial de precios no se puede eliminar.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precio_venta' => 'decimal:2',
            'vigente_desde' => 'datetime',
        ];
    }
}
