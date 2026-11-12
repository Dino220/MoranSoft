<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['taller_id', 'categoria_id', 'codigo', 'nombre', 'descripcion', 'unidad', 'precio_venta',
    'mano_obra_incluida', 'iva_porcentaje', 'requiere_serie', 'activo'])]
class Producto extends Model
{
    use Auditable, PerteneceAUnTaller, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'productos';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precio_venta' => 'decimal:2',
            'iva_porcentaje' => 'decimal:2',
            'requiere_serie' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    /**
     * Guarda cada cambio de precio en el historial, con fecha de vigencia y usuario.
     */
    protected static function booted(): void
    {
        static::created(fn (Producto $producto) => ProductoPrecio::create([
            'taller_id' => $producto->taller_id,
            'producto_id' => $producto->id,
            'precio_venta' => $producto->precio_venta,
            'vigente_desde' => now(),
            'usuario_id' => auth()->id(),
            'motivo' => 'Precio inicial',
        ]));

        static::updated(function (Producto $producto) {
            if ($producto->wasChanged('precio_venta')) {
                ProductoPrecio::create([
                    'taller_id' => $producto->taller_id,
                    'producto_id' => $producto->id,
                    'precio_venta' => $producto->precio_venta,
                    'vigente_desde' => now(),
                    'usuario_id' => auth()->id(),
                ]);
            }
        });
    }

    /**
     * @return BelongsTo<CategoriaProducto, $this>
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaProducto::class, 'categoria_id');
    }

    /**
     * @return HasMany<ProductoPrecio, $this>
     */
    public function precios(): HasMany
    {
        return $this->hasMany(ProductoPrecio::class)->orderBy('id');
    }
}
