<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use App\Services\Notificador;
use App\Services\ParametrosTaller;
use Database\Factories\CotizacionFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[Fillable(['taller_id', 'sucursal_id', 'cliente_id', 'equipo_id', 'validez_hasta', 'observaciones',
    'referencia', 'condiciones', 'garantia_dias', 'forma_pago'])]
class Cotizacion extends Model
{
    /** @use HasFactory<CotizacionFactory> */
    use Auditable, HasFactory, PerteneceAUnTaller, SoftDeletes;

    public const BORRADOR = 'BORRADOR';

    public const ENVIADA = 'ENVIADA';

    public const APROBADA = 'APROBADA';

    public const RECHAZADA = 'RECHAZADA';

    public const CONVERTIDA = 'CONVERTIDA';

    public const AJUSTE_MONTO = 'MONTO';

    public const AJUSTE_PORCENTAJE = 'PORCENTAJE';

    /** @var array<int, string> */
    public const AJUSTES = [self::AJUSTE_MONTO, self::AJUSTE_PORCENTAJE];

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
            'ajuste_valor' => 'decimal:2',
            'ajuste_monto' => 'decimal:2',
            'precio_minimo' => 'decimal:2',
            'requiere_autorizacion' => 'boolean',
            'autorizacion_subtotal' => 'decimal:2',
            'autorizada_at' => 'datetime',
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

    /**
     * @throws DomainException
     */
    public function emitir(): void
    {
        $this->recalcularTotales();

        if ($this->requiere_autorizacion && $this->autorizada_por_usuario_id === null) {
            throw new DomainException('El precio está por debajo del mínimo. El propietario debe autorizarlo antes de emitir la cotización.');
        }

        $this->cambiarEstado(self::ENVIADA, [self::BORRADOR]);

        $cliente = Cliente::withoutGlobalScopes()->find($this->cliente_id);

        if ($cliente !== null) {
            app(Notificador::class)->plantillaParaCliente('cotizacion_lista', $cliente, null, ['orden' => (string) $this->numero], 'cotizacion:'.$this->id.':emitida');
        }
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

            // El ajuste de ganancia viaja como una línea más, para que la orden cobre lo mismo que la cotización.
            if ((float) $this->ajuste_monto > 0) {
                OrdenDetalle::create([
                    'taller_id' => $this->taller_id,
                    'orden_servicio_id' => $orden->id,
                    'tipo' => 'otro',
                    'descripcion' => 'Servicio técnico',
                    'cantidad' => 1,
                    'precio_unitario' => $this->ajuste_monto,
                    'descuento' => 0,
                    'iva_porcentaje' => $this->ivaDelTaller(),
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
        $lineas = CotizacionDetalle::withoutGlobalScopes()->whereNull('deleted_at')->where('cotizacion_id', $this->id)->get();

        $base = round((float) $lineas->sum('subtotal'), 2);
        $ajuste = $this->montoAjusteGanancia($base);

        $subtotal = round($base + $ajuste, 2);
        $iva = round((float) $lineas->sum('iva') + round($ajuste * $this->ivaDelTaller() / 100, 2), 2);

        $atributos = [
            'ajuste_monto' => $ajuste,
            'subtotal' => $subtotal,
            'iva' => $iva,
            'total' => round($subtotal + $iva, 2),
            'precio_minimo' => $this->calcularPrecioMinimo(),
        ];
        $atributos['requiere_autorizacion'] = $atributos['subtotal'] < $atributos['precio_minimo'];

        // Si el precio cambió después de autorizarlo, la autorización ya no sirve.
        if ($this->autorizacion_subtotal !== null && round((float) $this->autorizacion_subtotal, 2) !== $subtotal) {
            $atributos += ['autorizada_por_usuario_id' => null, 'autorizada_at' => null, 'autorizacion_subtotal' => null];
        }

        $this->forceFill($atributos)->saveQuietly();
    }

    /**
     * Ajusta la ganancia de una cotización en borrador: un monto fijo en dólares o un porcentaje sobre el
     * subtotal de las líneas. El cambio queda en auditoría.
     *
     * @throws DomainException
     */
    public function ajustarGanancia(string $tipo, float $valor): void
    {
        $this->validarEditable();

        if (! in_array($tipo, self::AJUSTES, true)) {
            throw new DomainException('El tipo de ajuste no es válido.');
        }

        if ($valor < 0) {
            throw new DomainException('El ajuste de ganancia no puede ser negativo.');
        }

        if ($tipo === self::AJUSTE_PORCENTAJE && $valor > 100) {
            throw new DomainException('Un porcentaje de ganancia no puede ser mayor que 100.');
        }

        $this->ajuste_tipo = $tipo;
        $this->ajuste_valor = round($valor, 2);
        $this->save();

        $this->recalcularTotales();
    }

    /**
     * @throws DomainException
     */
    public function quitarAjusteGanancia(): void
    {
        $this->validarEditable();

        $this->ajuste_tipo = null;
        $this->ajuste_valor = null;
        $this->save();

        $this->recalcularTotales();
    }

    /**
     * Monto en dólares del ajuste de ganancia sobre una base dada.
     */
    public function montoAjusteGanancia(float $base): float
    {
        if ($this->ajuste_tipo === null || $this->ajuste_valor === null) {
            return 0.0;
        }

        $valor = (float) $this->ajuste_valor;

        return $this->ajuste_tipo === self::AJUSTE_PORCENTAJE
            ? round($base * $valor / 100, 2)
            : round($valor, 2);
    }

    /**
     * El propietario autoriza emitir la cotización aunque el precio esté por debajo del mínimo.
     *
     * @throws DomainException
     */
    public function autorizarPrecioBajo(Usuario $usuario): void
    {
        $this->validarEditable();

        if (! $this->esPropietario($usuario)) {
            throw new DomainException('Solo el propietario puede autorizar un precio por debajo del mínimo.');
        }

        $this->recalcularTotales();

        if (! $this->requiere_autorizacion) {
            throw new DomainException('La cotización no está por debajo del precio mínimo.');
        }

        $this->forceFill([
            'autorizada_por_usuario_id' => $usuario->id,
            'autorizada_at' => now(),
            'autorizacion_subtotal' => $this->subtotal,
        ])->save();
    }

    /**
     * Piso de precio: costo de los servicios de la cotización, más el margen mínimo del taller.
     * Las líneas sin servicio no tienen costo de referencia y no entran en el cálculo.
     */
    public function calcularPrecioMinimo(): float
    {
        $sucursal = Sucursal::withoutGlobalScopes()->findOrFail($this->sucursal_id);
        $taller = Taller::withoutGlobalScopes()->findOrFail($this->taller_id);
        $factor = 1 + (float) (new ParametrosTaller)->obtener($taller, 'margen_minimo_porcentaje') / 100;

        $minimo = 0.0;

        $lineas = CotizacionDetalle::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('cotizacion_id', $this->id)
            ->whereNotNull('servicio_id')
            ->get();

        foreach ($lineas as $linea) {
            $servicio = Servicio::withoutGlobalScopes()->findOrFail($linea->servicio_id);
            $costo = (float) $servicio->costear($sucursal)['costo_total'];

            $minimo += (float) $linea->cantidad * $costo * $factor;
        }

        return round($minimo, 2);
    }

    private function esPropietario(Usuario $usuario): bool
    {
        return $usuario->rol?->nombre === Rol::PROPIETARIO && (bool) $usuario->rol?->es_sistema;
    }

    /**
     * @throws DomainException
     */
    private function validarEditable(): void
    {
        if ($this->estado !== self::BORRADOR) {
            throw new DomainException('Solo se puede modificar una cotización en borrador.');
        }
    }

    private function ivaDelTaller(): float
    {
        $taller = Taller::withoutGlobalScopes()->findOrFail($this->taller_id);

        return (float) (new ParametrosTaller)->obtener($taller, 'iva_porcentaje');
    }

    /**
     * @return BelongsTo<Cliente, $this>
     */
    /**
     * Sucursal donde se hizo la cotización.
     *
     * @return BelongsTo<Sucursal, $this>
     */
    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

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
