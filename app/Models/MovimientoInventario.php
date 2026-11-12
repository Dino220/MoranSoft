<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Kardex: cada entrada, salida, ajuste o devolución. Solo escritura.
 */
#[Fillable(['taller_id', 'sucursal_id', 'producto_id', 'lote_id', 'tipo', 'cantidad', 'saldo_resultante',
    'costo_unitario', 'referencia_tipo', 'referencia_id', 'motivo', 'usuario_id', 'fecha'])]
class MovimientoInventario extends Model
{
    use PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'movimientos_inventario';

    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('El kardex no se puede modificar.'));
        static::deleting(fn () => throw new LogicException('El kardex no se puede eliminar.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'saldo_resultante' => 'decimal:2',
            'costo_unitario' => 'decimal:4',
            'fecha' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}
