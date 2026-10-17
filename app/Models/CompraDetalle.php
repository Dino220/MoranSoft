<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\CalculaLinea;
use App\Models\Concerns\PerteneceAUnTaller;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de compra. El precio_unitario de la línea es el costo que pagó la sucursal.
 */
#[Fillable(['taller_id', 'compra_id', 'producto_id', 'cantidad', 'precio_unitario',
    'descuento', 'iva_porcentaje'])]
class CompraDetalle extends Model
{
    use Auditable, CalculaLinea, PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'compra_detalles';

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'precio_unitario' => 'decimal:4',
            'descuento' => 'decimal:2',
            'iva_porcentaje' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'iva' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (CompraDetalle $linea) => self::exigirBorrador($linea));
        static::deleting(fn (CompraDetalle $linea) => self::exigirBorrador($linea));

        static::saved(fn (CompraDetalle $linea) => $linea->compra?->recalcularTotales());
        static::deleted(fn (CompraDetalle $linea) => $linea->compra?->recalcularTotales());
    }

    /**
     * Una compra recibida o anulada ya no se puede cambiar, para que el historial no se altere.
     *
     * @throws DomainException
     */
    private static function exigirBorrador(CompraDetalle $linea): void
    {
        $compra = Compra::withoutGlobalScopes()->find($linea->compra_id);

        if ($compra && $compra->estado !== Compra::BORRADOR) {
            throw new DomainException('Solo se pueden modificar las líneas de una compra en borrador.');
        }
    }

    /**
     * @return BelongsTo<Compra, $this>
     */
    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
