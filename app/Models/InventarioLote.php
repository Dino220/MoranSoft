<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entrada de un producto por compra, con su costo y cuánto queda disponible.
 * Permite saber de qué proveedor y a qué costo salió cada repuesto usado.
 */
#[Fillable(['taller_id', 'sucursal_id', 'producto_id', 'proveedor_id', 'compra_detalle_id', 'referencia_compra',
    'costo_unitario', 'cantidad_inicial', 'cantidad_disponible', 'fecha_ingreso'])]
class InventarioLote extends Model
{
    use PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'inventario_lotes';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'costo_unitario' => 'decimal:4',
            'cantidad_inicial' => 'decimal:2',
            'cantidad_disponible' => 'decimal:2',
            'fecha_ingreso' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Proveedor, $this>
     */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }
}
