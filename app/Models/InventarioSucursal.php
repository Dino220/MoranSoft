<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Existencias de un producto en una sucursal, con su semáforo de stock.
 */
#[Fillable(['taller_id', 'sucursal_id', 'producto_id', 'stock', 'stock_minimo', 'stock_maximo', 'ubicacion'])]
class InventarioSucursal extends Model
{
    use Auditable, PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'inventario_sucursal';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock' => 'decimal:2',
            'stock_minimo' => 'decimal:2',
            'stock_maximo' => 'decimal:2',
        ];
    }

    /**
     * Semáforo de stock: rojo sin existencias, amarillo en o bajo el mínimo, verde en el resto.
     */
    public function semaforo(): string
    {
        $stock = (float) $this->stock;

        if ($stock <= 0) {
            return 'rojo';
        }

        return $stock <= (float) $this->stock_minimo ? 'amarillo' : 'verde';
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
