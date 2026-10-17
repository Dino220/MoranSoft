<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Database\Factories\CotizacionFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[Fillable(['taller_id', 'sucursal_id', 'cliente_id', 'equipo_id', 'validez_hasta', 'observaciones'])]
class Cotizacion extends Model
{
    /** @use HasFactory<CotizacionFactory> */
    use Auditable, HasFactory, PerteneceAUnTaller, SoftDeletes;

    public const BORRADOR = 'BORRADOR';

    public const ENVIADA = 'ENVIADA';

    public const APROBADA = 'APROBADA';

    public const RECHAZADA = 'RECHAZADA';

    public const CONVERTIDA = 'CONVERTIDA';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'cotizaciones';

    /**
     * Estados que cuentan como cotización emitida (posible reparación).
     *
     * @var array<int, string>
     */
    public const EMITIDAS = [self::ENVIADA, self::APROBADA, self::RECHAZADA, self::CONVERTIDA];

    /**
     * Estados que cuentan como aprobada (reparación confirmada por el cliente).
     *
     * @var array<int, string>
     */
    public const APROBADAS = [self::APROBADA, self::CONVERTIDA];

    protected function casts(): array
    {
        return [
            'validez_hasta' => 'date',
            'subtotal' => 'decimal:2',
            'iva' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Cotizacion $cotizacion) {
            $cotizacion->estado ??= self::BORRADOR;

            if (empty($cotizacion->numero)) {
                $cotizacion->numero = $cotizacion->generarNumero();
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

        return sprintf('COT-%s-%06d', $codigo, $consecutivo);
    }

    public function emitir(): void
    {
        $this->cambiarEstado(self::ENVIADA, [self::BORRADOR]);
    }

    public function aprobar(): void
    {
        $this->cambiarEstado(self::APROBADA, [self::ENVIADA]);
    }

    public function rechazar(): void
    {
        $this->cambiarEstado(self::RECHAZADA, [self::ENVIADA]);
    }

    /**
     * Convierte una cotización aprobada en orden de servicio, copiando sus líneas.
     *
     * @throws DomainException
     */
    public function convertirEnOrden(Usuario $usuario): OrdenServicio
    {
        if ($this->estado !== self::APROBADA) {
            throw new DomainException('Solo se puede convertir una cotización aprobada.');
        }

        if ($this->equipo_id === null) {
            throw new DomainException('La cotización debe tener un equipo para convertirse en orden.');
        }

        return DB::transaction(function () use ($usuario) {
            $orden = OrdenServicio::create([
                'taller_id' => $this->taller_id,
                'sucursal_id' => $this->sucursal_id,
                'cliente_id' => $this->cliente_id,
                'equipo_id' => $this->equipo_id,
                'tipo_servicio' => 'reparacion',
                'recibido_por_usuario_id' => $usuario->id,
                'falla_reportada' => 'Reparación según cotización '.$this->numero,
                'observaciones_recepcion' => $this->observaciones,
            ]);

            foreach ($this->detalles()->get() as $linea) {
                OrdenDetalle::create([
                    'taller_id' => $this->taller_id,
                    'orden_servicio_id' => $orden->id,
                    'tipo' => $linea->tipo,
                    'descripcion' => $linea->descripcion,
                    'cantidad' => $linea->cantidad,
                    'precio_unitario' => $linea->precio_unitario,
                    'descuento' => $linea->descuento,
                    'iva_porcentaje' => $linea->iva_porcentaje,
                ]);
            }

            $this->estado = self::CONVERTIDA;
            $this->orden_servicio_id = $orden->id;
            $this->save();

            return $orden->fresh();
        });
    }

    /**
     * @param  array<int, string>  $desdeEstados
     *
     * @throws DomainException
     */
    private function cambiarEstado(string $nuevo, array $desdeEstados): void
    {
        if (! in_array($this->estado, $desdeEstados, true)) {
            throw new DomainException("No se puede pasar la cotización de {$this->estado} a {$nuevo}.");
        }

        $this->estado = $nuevo;
        $this->save();
    }

    /**
     * Recalcula subtotal, IVA y total a partir de las líneas.
     */
    public function recalcularTotales(): void
    {
        $lineas = CotizacionDetalle::withoutGlobalScopes()->where('cotizacion_id', $this->id)->get();

        $this->forceFill([
            'subtotal' => round((float) $lineas->sum('subtotal'), 2),
            'iva' => round((float) $lineas->sum('iva'), 2),
            'total' => round((float) $lineas->sum('total'), 2),
        ])->saveQuietly();
    }

    /**
     * @return BelongsTo<Cliente, $this>
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * @return HasMany<CotizacionDetalle, $this>
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(CotizacionDetalle::class)->orderBy('id');
    }
}
