<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Documento que acompaña el traslado de productos entre dos sucursales. Agrupa una o más
 * transferencias del mismo origen y destino. La sucursal de destino confirma la recepción.
 * Es un documento interno: no es una guía de remisión del SRI: en pantalla se llama "traslado entre sucursales".
 */
#[Fillable(['taller_id', 'sucursal_origen_id', 'sucursal_destino_id', 'transportista', 'observaciones',
    'emitida_por_usuario_id', 'emitida_at'])]
class GuiaRemision extends Model
{
    use Auditable, PerteneceAUnTaller;

    public const EMITIDA = 'EMITIDA';

    public const RECIBIDA = 'RECIBIDA';

    public const ANULADA = 'ANULADA';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'guias_remision';

    protected function casts(): array
    {
        return [
            'emitida_at' => 'datetime',
            'recibida_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (GuiaRemision $guia) {
            $guia->estado ??= self::EMITIDA;

            if (empty($guia->numero)) {
                $guia->numero = $guia->generarNumero();
            }
        });
    }

    private function generarNumero(): string
    {
        $codigo = Sucursal::withoutGlobalScopes()->findOrFail($this->sucursal_origen_id)->codigo;

        $consecutivo = static::withoutGlobalScopes()
            ->where('sucursal_origen_id', $this->sucursal_origen_id)
            ->count() + 1;

        return sprintf('GRM-%s-%06d', $codigo, $consecutivo);
    }

    /**
     * Emite una guía con las transferencias indicadas (modelos o ids). Todas deben ser del taller de quien emite,
     * tener el mismo origen y destino, y no estar ya en otra guía.
     *
     * @param  iterable<int, TransferenciaInventario|int>  $transferencias
     *
     * @throws DomainException
     */
    public static function emitir(iterable $transferencias, Usuario $usuario, ?string $transportista = null, ?string $observaciones = null): self
    {
        $lista = collect($transferencias)
            ->map(fn ($t) => $t instanceof TransferenciaInventario
                ? $t
                : TransferenciaInventario::withoutGlobalScopes()->findOrFail($t))
            ->values();

        if ($lista->isEmpty()) {
            throw new DomainException('La guía necesita al menos una transferencia.');
        }

        $origen = $lista->first()->sucursal_origen_id;
        $destino = $lista->first()->sucursal_destino_id;

        foreach ($lista as $transferencia) {
            if ($transferencia->taller_id !== $usuario->taller_id) {
                throw new DomainException('Una de las transferencias pertenece a otro taller.');
            }

            if ($transferencia->sucursal_origen_id !== $origen || $transferencia->sucursal_destino_id !== $destino) {
                throw new DomainException('Todas las transferencias de una guía deben tener el mismo origen y destino.');
            }
        }

        $yaIncluidas = GuiaRemisionDetalle::withoutGlobalScopes()
            ->whereIn('transferencia_inventario_id', $lista->pluck('id')->all())
            ->exists();

        if ($yaIncluidas) {
            throw new DomainException('Una de las transferencias ya está incluida en otra guía.');
        }

        return DB::transaction(function () use ($lista, $usuario, $origen, $destino, $transportista, $observaciones) {
            $guia = static::create([
                'taller_id' => $usuario->taller_id,
                'sucursal_origen_id' => $origen,
                'sucursal_destino_id' => $destino,
                'transportista' => $transportista,
                'observaciones' => $observaciones,
                'emitida_por_usuario_id' => $usuario->id,
                'emitida_at' => now(),
            ]);

            foreach ($lista as $transferencia) {
                GuiaRemisionDetalle::create([
                    'taller_id' => $usuario->taller_id,
                    'guia_remision_id' => $guia->id,
                    'transferencia_inventario_id' => $transferencia->id,
                ]);
            }

            return $guia;
        });
    }

    /**
     * La sucursal de destino confirma que recibió el traslado. Si la persona está asignada a sucursales,
     * una de ellas debe ser la de destino.
     *
     * @throws DomainException
     */
    public function recibir(Usuario $usuario, ?string $observaciones = null): void
    {
        if ($this->estado !== self::EMITIDA) {
            throw new DomainException('Solo se puede recibir una guía emitida.');
        }

        if ($usuario->taller_id !== $this->taller_id) {
            throw new DomainException('El usuario pertenece a otro taller.');
        }

        $sucursalesDelUsuario = DB::table('usuario_sucursal')->where('usuario_id', $usuario->id)->pluck('sucursal_id');

        if ($sucursalesDelUsuario->isNotEmpty() && ! $sucursalesDelUsuario->contains($this->sucursal_destino_id)) {
            throw new DomainException('Solo personal de la sucursal de destino puede recibir la guía.');
        }

        $this->forceFill([
            'estado' => self::RECIBIDA,
            'recibida_por_usuario_id' => $usuario->id,
            'recibida_at' => now(),
            'observaciones_recepcion' => $observaciones,
        ])->save();
    }

    /**
     * Anula una guía que aún no se recibió. Sus transferencias quedan libres para ir en otra guía.
     * El inventario no se toca: la transferencia ya ocurrió.
     *
     * @throws DomainException
     */
    public function anular(string $motivo): void
    {
        if ($this->estado !== self::EMITIDA) {
            throw new DomainException('Solo se puede anular una guía emitida.');
        }

        if (trim($motivo) === '') {
            throw new DomainException('La anulación necesita un motivo.');
        }

        DB::transaction(function () use ($motivo) {
            GuiaRemisionDetalle::withoutGlobalScopes()->where('guia_remision_id', $this->id)->delete();

            $this->forceFill([
                'estado' => self::ANULADA,
                'motivo_anulacion' => $motivo,
            ])->save();
        });
    }

    /**
     * Productos que viajan en la guía, para imprimirla.
     *
     * @return Collection<int, array{codigo: string, producto: string, cantidad: float}>
     */
    public function lineas(): Collection
    {
        return GuiaRemisionDetalle::withoutGlobalScopes()
            ->where('guia_remision_id', $this->id)
            ->orderBy('id')
            ->get()
            ->map(function (GuiaRemisionDetalle $detalle) {
                $transferencia = TransferenciaInventario::withoutGlobalScopes()->findOrFail($detalle->transferencia_inventario_id);
                $producto = Producto::withoutGlobalScopes()->findOrFail($transferencia->producto_id);

                return [
                    'codigo' => (string) $producto->codigo,
                    'producto' => (string) $producto->nombre,
                    'cantidad' => (float) $transferencia->cantidad,
                ];
            });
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
     * @return HasMany<GuiaRemisionDetalle, $this>
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(GuiaRemisionDetalle::class)->orderBy('id');
    }
}
