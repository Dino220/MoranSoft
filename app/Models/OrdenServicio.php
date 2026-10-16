<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Carbon\CarbonInterface;
use Database\Factories\OrdenServicioFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[Fillable(['taller_id', 'sucursal_id', 'cliente_id', 'equipo_id', 'tipo_servicio', 'orden_origen_id',
    'recibido_por_usuario_id', 'tecnico_id', 'prioridad', 'falla_reportada', 'diagnostico',
    'observaciones_recepcion', 'fecha_estimada', 'garantia_tipo', 'garantia_valor', 'garantia_hasta',
    'garantia_condiciones'])]
class OrdenServicio extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ordenes_servicio';

    /** @use HasFactory<OrdenServicioFactory> */
    use Auditable, HasFactory, PerteneceAUnTaller, SoftDeletes;

    public const ESTADO_RECIBIDO = 'RECIBIDO';

    public const ESTADO_EN_DIAGNOSTICO = 'EN_DIAGNOSTICO';

    public const ESTADO_ESPERANDO_APROBACION = 'ESPERANDO_APROBACION';

    public const ESTADO_EN_REPARACION = 'EN_REPARACION';

    public const ESTADO_LISTO = 'LISTO';

    public const ESTADO_ENTREGADO = 'ENTREGADO';

    public const ESTADO_CANCELADO = 'CANCELADO';

    /**
     * Transiciones permitidas entre estados. Cualquier otro cambio se rechaza.
     *
     * @var array<string, array<int, string>>
     */
    public const TRANSICIONES = [
        self::ESTADO_RECIBIDO => [self::ESTADO_EN_DIAGNOSTICO, self::ESTADO_CANCELADO],
        self::ESTADO_EN_DIAGNOSTICO => [self::ESTADO_ESPERANDO_APROBACION, self::ESTADO_EN_REPARACION, self::ESTADO_CANCELADO],
        self::ESTADO_ESPERANDO_APROBACION => [self::ESTADO_EN_REPARACION, self::ESTADO_CANCELADO],
        self::ESTADO_EN_REPARACION => [self::ESTADO_LISTO, self::ESTADO_EN_DIAGNOSTICO, self::ESTADO_CANCELADO],
        self::ESTADO_LISTO => [self::ESTADO_ENTREGADO, self::ESTADO_EN_REPARACION],
        self::ESTADO_ENTREGADO => [],
        self::ESTADO_CANCELADO => [],
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_estimada' => 'date',
            'fecha_entrega' => 'datetime',
            'garantia_hasta' => 'date',
            'subtotal' => 'decimal:2',
            'iva' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (OrdenServicio $orden) {
            $orden->estado ??= self::ESTADO_RECIBIDO;

            if (empty($orden->numero)) {
                $orden->numero = $orden->generarNumero();
            }
        });

        static::created(function (OrdenServicio $orden) {
            OrdenEstado::create([
                'orden_servicio_id' => $orden->id,
                'estado_anterior' => null,
                'estado_nuevo' => $orden->estado,
                'usuario_id' => $orden->recibido_por_usuario_id,
                'comentario' => 'Orden recibida',
            ]);
        });
    }

    /**
     * Número consecutivo por sucursal, por ejemplo OS-MAT-000001.
     */
    private function generarNumero(): string
    {
        $codigo = Sucursal::withoutGlobalScopes()->findOrFail($this->sucursal_id)->codigo;

        $consecutivo = static::withoutGlobalScopes()
            ->withTrashed()
            ->where('sucursal_id', $this->sucursal_id)
            ->count() + 1;

        return sprintf('OS-%s-%06d', $codigo, $consecutivo);
    }

    /**
     * Cambia el estado de la orden si la transición está permitida y registra el historial.
     *
     * @throws DomainException
     */
    public function cambiarEstado(string $nuevo, Usuario $usuario, ?string $comentario = null): void
    {
        $anterior = $this->estado;

        if ($anterior === $nuevo) {
            return;
        }

        if (! in_array($nuevo, self::TRANSICIONES[$anterior] ?? [], true)) {
            throw new DomainException("No se puede pasar la orden de {$anterior} a {$nuevo}.");
        }

        if ($nuevo === self::ESTADO_ENTREGADO && $this->saldo() > 0) {
            throw new DomainException('La orden tiene saldo pendiente y no puede entregarse.');
        }

        DB::transaction(function () use ($nuevo, $anterior, $usuario, $comentario) {
            $this->estado = $nuevo;

            if ($nuevo === self::ESTADO_ENTREGADO) {
                $this->fecha_entrega = now();
                $this->garantia_hasta = $this->calcularGarantiaHasta();
            }

            $this->save();

            OrdenEstado::create([
                'orden_servicio_id' => $this->id,
                'estado_anterior' => $anterior,
                'estado_nuevo' => $nuevo,
                'usuario_id' => $usuario->id,
                'comentario' => $comentario,
            ]);
        });
    }

    /**
     * Fecha límite de la garantía según el tipo elegido por el taller.
     */
    private function calcularGarantiaHasta(): ?CarbonInterface
    {
        $entrega = $this->fecha_entrega ?? now();

        return match ($this->garantia_tipo) {
            'dias' => $entrega->copy()->addDays((int) $this->garantia_valor),
            'meses' => $entrega->copy()->addMonths((int) $this->garantia_valor),
            'hasta_fecha', 'manual' => $this->garantia_hasta,
            default => null,
        };
    }

    /**
     * @return BelongsTo<Cliente, $this>
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * @return BelongsTo<Equipo, $this>
     */
    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }

    /**
     * @return BelongsTo<Sucursal, $this>
     */
    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    /**
     * @return HasMany<OrdenEstado, $this>
     */
    public function historial(): HasMany
    {
        return $this->hasMany(OrdenEstado::class)->orderBy('id');
    }

    /**
     * @return HasMany<OrdenEvidencia, $this>
     */
    public function evidencias(): HasMany
    {
        return $this->hasMany(OrdenEvidencia::class);
    }

    /**
     * Recalcula subtotal, IVA y total a partir de los detalles.
     */
    public function recalcularTotales(): void
    {
        $detalles = OrdenDetalle::withoutGlobalScopes()->where('orden_servicio_id', $this->id)->get();

        $this->forceFill([
            'subtotal' => round((float) $detalles->sum('subtotal'), 2),
            'iva' => round((float) $detalles->sum('iva'), 2),
            'total' => round((float) $detalles->sum('total'), 2),
        ])->saveQuietly();
    }

    /**
     * Total pagado con pagos no anulados.
     */
    public function pagado(): float
    {
        return round((float) Pago::withoutGlobalScopes()
            ->where('orden_servicio_id', $this->id)
            ->where('anulado', false)
            ->sum('monto'), 2);
    }

    /**
     * Saldo pendiente de la orden.
     */
    public function saldo(): float
    {
        $total = (float) static::withoutGlobalScopes()->whereKey($this->id)->value('total');

        return round($total - $this->pagado(), 2);
    }

    /**
     * @return HasMany<OrdenDetalle, $this>
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(OrdenDetalle::class)->orderBy('id');
    }

    /**
     * @return HasMany<Pago, $this>
     */
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class)->orderBy('id');
    }

    /**
     * Crea la revisión de recepción a partir de los elementos del tipo de equipo.
     * No duplica la revisión si ya existe.
     */
    public function cargarChecklist(): void
    {
        if (OrdenChecklist::withoutGlobalScopes()->where('orden_servicio_id', $this->id)->exists()) {
            return;
        }

        $tipoId = Equipo::withoutGlobalScopes()->find($this->equipo_id)?->modelo?->tipo_equipo_id;

        ChecklistItemEquipo::withoutGlobalScopes()
            ->where('tipo_equipo_id', $tipoId)
            ->where('activo', true)
            ->orderBy('id')
            ->get()
            ->each(fn (ChecklistItemEquipo $item) => OrdenChecklist::create([
                'taller_id' => $this->taller_id,
                'orden_servicio_id' => $this->id,
                'nombre' => $item->nombre,
                'presente' => false,
            ]));
    }

    /**
     * Asigna un técnico. La asignación anterior queda cerrada con su fecha de fin.
     *
     * @throws DomainException
     */
    public function asignarTecnico(Usuario $tecnico, Usuario $asignadoPor): void
    {
        if (! $tecnico->activo || (int) $tecnico->taller_id !== (int) $this->taller_id) {
            throw new DomainException('El técnico debe estar activo y pertenecer al mismo taller.');
        }

        DB::transaction(function () use ($tecnico, $asignadoPor) {
            OrdenAsignacion::withoutGlobalScopes()
                ->where('orden_servicio_id', $this->id)
                ->whereNull('fecha_fin')
                ->get()
                ->each(fn (OrdenAsignacion $abierta) => $abierta->update(['fecha_fin' => now()]));

            OrdenAsignacion::create([
                'taller_id' => $this->taller_id,
                'orden_servicio_id' => $this->id,
                'tecnico_id' => $tecnico->id,
                'asignado_por_usuario_id' => $asignadoPor->id,
                'fecha_inicio' => now(),
            ]);

            $this->tecnico_id = $tecnico->id;
            $this->save();
        });
    }

    /**
     * @return HasMany<OrdenChecklist, $this>
     */
    public function checklist(): HasMany
    {
        return $this->hasMany(OrdenChecklist::class, 'orden_servicio_id')->orderBy('id');
    }

    /**
     * @return HasMany<OrdenAsignacion, $this>
     */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(OrdenAsignacion::class, 'orden_servicio_id')->orderBy('id');
    }
}
