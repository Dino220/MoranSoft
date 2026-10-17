<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use App\Services\Inventario;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * Compra a un proveedor para una sucursal. Al recibirla, cada línea entra al
 * inventario como lote con su costo, para poder rastrear después de qué compra salió cada repuesto.
 */
#[Fillable(['taller_id', 'sucursal_id', 'proveedor_id', 'usuario_id', 'referencia_factura',
    'fecha_compra', 'observaciones'])]
class Compra extends Model
{
    use Auditable, PerteneceAUnTaller, SoftDeletes;

    public const BORRADOR = 'BORRADOR';

    public const RECIBIDA = 'RECIBIDA';

    public const ANULADA = 'ANULADA';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'compras';

    protected function casts(): array
    {
        return [
            'fecha_compra' => 'date',
            'recibida_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'iva' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Compra $compra) {
            $compra->estado ??= self::BORRADOR;

            if (empty($compra->numero)) {
                $compra->numero = $compra->generarNumero();
            }
        });
    }

    private function generarNumero(): string
    {
        $codigo = Sucursal::withoutGlobalScopes()->findOrFail($this->sucursal_id)->codigo;

        $consecutivo = static::withoutGlobalScopes()
            ->withTrashed()
            ->where('sucursal_id', $this->sucursal_id)
            ->count() + 1;

        return sprintf('CMP-%s-%06d', $codigo, $consecutivo);
    }

    /**
     * Recibe la compra: crea un lote por línea y suma el stock. Todo ocurre en una transacción.
     *
     * @throws DomainException
     */
    public function recibir(Usuario $usuario): void
    {
        if ($this->estado !== self::BORRADOR) {
            throw new DomainException('Solo se puede recibir una compra en borrador.');
        }

        $lineas = $this->detalles()->get();

        if ($lineas->isEmpty()) {
            throw new DomainException('La compra no tiene líneas para recibir.');
        }

        DB::transaction(function () use ($usuario, $lineas) {
            $sucursal = Sucursal::withoutGlobalScopes()->findOrFail($this->sucursal_id);
            $proveedor = Proveedor::withoutGlobalScopes()->findOrFail($this->proveedor_id);
            $inventario = app(Inventario::class);

            foreach ($lineas as $linea) {
                $producto = Producto::withoutGlobalScopes()->findOrFail($linea->producto_id);

                $inventario->registrarEntrada(
                    $sucursal,
                    $producto,
                    (float) $linea->cantidad,
                    (float) $linea->precio_unitario,
                    $proveedor,
                    $this->numero,
                    $usuario,
                    'Compra '.$this->numero,
                    $linea->id,
                );
            }

            $this->estado = self::RECIBIDA;
            $this->recibida_at = now();
            $this->save();
        });
    }

    /**
     * Anula una compra que aún no se ha recibido. Una compra recibida ya afectó el inventario.
     *
     * @throws DomainException
     */
    public function anular(string $motivo): void
    {
        if ($this->estado !== self::BORRADOR) {
            throw new DomainException('Solo se puede anular una compra en borrador. Una compra recibida afecta el inventario.');
        }

        $this->forceFill([
            'estado' => self::ANULADA,
            'motivo_anulacion' => $motivo,
        ])->save();
    }

    /**
     * Recalcula subtotal, IVA y total a partir de las líneas.
     */
    public function recalcularTotales(): void
    {
        $lineas = CompraDetalle::withoutGlobalScopes()->where('compra_id', $this->id)->get();

        $this->forceFill([
            'subtotal' => round((float) $lineas->sum('subtotal'), 2),
            'iva' => round((float) $lineas->sum('iva'), 2),
            'total' => round((float) $lineas->sum('total'), 2),
        ])->saveQuietly();
    }

    /**
     * @return BelongsTo<Proveedor, $this>
     */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    /**
     * @return BelongsTo<Sucursal, $this>
     */
    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    /**
     * @return HasMany<CompraDetalle, $this>
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(CompraDetalle::class)->orderBy('id');
    }
}
