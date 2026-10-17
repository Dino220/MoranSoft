<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Qué lote y a qué costo se usó en cada línea de una orden. Solo escritura.
 */
#[Fillable(['taller_id', 'orden_detalle_id', 'lote_id', 'cantidad', 'costo_unitario'])]
class OrdenDetalleLote extends Model
{
    use PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'orden_detalle_lotes';

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('La trazabilidad de repuestos no se puede modificar.'));
        static::deleting(fn () => throw new LogicException('La trazabilidad de repuestos no se puede eliminar.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'costo_unitario' => 'decimal:4',
        ];
    }
}
