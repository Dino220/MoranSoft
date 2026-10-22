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
use Illuminate\Support\Facades\DB;

/**
 * Pedido de materiales de un técnico para una orden. Al aprobarlo, el bodeguero despacha
 * los repuestos por FIFO y quedan como líneas de la orden, con su trazabilidad.
 */
#[Fillable(['taller_id', 'sucursal_id', 'orden_servicio_id', 'solicitante_id', 'observaciones'])]
class Requisicion extends Model
{
    use Auditable, PerteneceAUnTaller;

    public const SOLICITADA = 'SOLICITADA';

    public const APROBADA = 'APROBADA';

    public const RECHAZADA = 'RECHAZADA';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'requisiciones';

    protected function casts(): array
    {
        return [
            'resuelta_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Requisicion $requisicion) {
            $requisicion->estado ??= self::SOLICITADA;

            if (empty($requisicion->numero)) {
                $requisicion->numero = $requisicion->generarNumero();
            }
        });
    }

    private function generarNumero(): string
    {
        $codigo = Sucursal::withoutGlobalScopes()->findOrFail($this->sucursal_id)->codigo;

        $consecutivo = static::withoutGlobalScopes()
            ->where('sucursal_id', $this->sucursal_id)
            ->count() + 1;

        return sprintf('REQ-%s-%06d', $codigo, $consecutivo);
    }

    /**
     * Crea una requisición con sus líneas. Cada línea es ['producto_id' => int, 'cantidad' => float].
     *
     * @param  array<int, array{producto_id: int, cantidad: float|int|string}>  $lineas
     *
     * @throws DomainException
     */
    public static function solicitar(OrdenServicio $orden, Usuario $solicitante, array $lineas, ?string $observaciones = null): self
    {
        if (in_array($orden->estado, [OrdenServicio::ESTADO_ENTREGADO, OrdenServicio::ESTADO_CANCELADO], true)) {
            throw new DomainException('No se pueden pedir materiales para una orden entregada o cancelada.');
        }

        if ($lineas === []) {
            throw new DomainException('La requisición necesita al menos un producto.');
        }

        foreach ($lineas as $linea) {
            if ((float) $linea['cantidad'] <= 0) {
                throw new DomainException('Cada producto pedido debe tener una cantidad mayor que cero.');
            }
        }

        return DB::transaction(function () use ($orden, $solicitante, $lineas, $observaciones) {
            $requisicion = static::create([
                'taller_id' => $orden->taller_id,
                'sucursal_id' => $orden->sucursal_id,
                'orden_servicio_id' => $orden->id,
                'solicitante_id' => $solicitante->id,
                'observaciones' => $observaciones,
            ]);

            foreach ($lineas as $linea) {
                RequisicionDetalle::create([
                    'taller_id' => $orden->taller_id,
                    'requisicion_id' => $requisicion->id,
                    'producto_id' => $linea['producto_id'],
                    'cantidad' => $linea['cantidad'],
                ]);
            }

            return $requisicion;
        });
    }

    /**
     * Aprueba la requisición: agrega cada producto a la orden con su precio de venta y lo despacha
     * del inventario por FIFO. Si falta stock en cualquier línea, no se aplica nada.
     *
     * @throws DomainException
     */
    public function aprobar(Usuario $aprobador): void
    {
        if ($this->estado !== self::SOLICITADA) {
            throw new DomainException('Solo se puede aprobar una requisición solicitada.');
        }

        $orden = OrdenServicio::withoutGlobalScopes()->findOrFail($this->orden_servicio_id);

        if (in_array($orden->estado, [OrdenServicio::ESTADO_ENTREGADO, OrdenServicio::ESTADO_CANCELADO], true)) {
            throw new DomainException('La orden ya está entregada o cancelada.');
        }

        $inventario = app(Inventario::class);

        DB::transaction(function () use ($aprobador, $orden, $inventario) {
            foreach ($this->detalles()->get() as $linea) {
                $producto = Producto::withoutGlobalScopes()->findOrFail($linea->producto_id);

                $detalle = OrdenDetalle::create([
                    'taller_id' => $orden->taller_id,
                    'orden_servicio_id' => $orden->id,
                    'tipo' => 'repuesto',
                    'producto_id' => $producto->id,
                    'descripcion' => $producto->nombre,
                    'cantidad' => $linea->cantidad,
                    'precio_unitario' => $producto->precio_venta,
                    'descuento' => 0,
                    'iva_porcentaje' => $producto->iva_porcentaje,
                ]);

                $inventario->despacharRepuesto($detalle, $aprobador);

                $linea->update(['orden_detalle_id' => $detalle->id]);
            }

            $this->forceFill([
                'estado' => self::APROBADA,
                'resuelta_por_usuario_id' => $aprobador->id,
                'resuelta_at' => now(),
            ])->save();
        });
    }

    /**
     * Rechaza la requisición dejando el motivo.
     *
     * @throws DomainException
     */
    public function rechazar(Usuario $quien, string $motivo): void
    {
        if ($this->estado !== self::SOLICITADA) {
            throw new DomainException('Solo se puede rechazar una requisición solicitada.');
        }

        if (trim($motivo) === '') {
            throw new DomainException('El rechazo necesita un motivo.');
        }

        $this->forceFill([
            'estado' => self::RECHAZADA,
            'motivo_rechazo' => $motivo,
            'resuelta_por_usuario_id' => $quien->id,
            'resuelta_at' => now(),
        ])->save();
    }

    /**
     * @return BelongsTo<OrdenServicio, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'solicitante_id');
    }

    /**
     * @return HasMany<RequisicionDetalle, $this>
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(RequisicionDetalle::class)->orderBy('id');
    }
}
