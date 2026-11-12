<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use App\Services\Notificador;
use Carbon\CarbonInterface;
use Database\Factories\OrdenServicioFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
     * Cómo se le muestra cada estado al cliente.
     *
     * @var array<string, string>
     */
    public const ESTADOS_TEXTO = [
        self::ESTADO_RECIBIDO => 'Recibido',
        self::ESTADO_EN_DIAGNOSTICO => 'En diagnóstico',
        self::ESTADO_ESPERANDO_APROBACION => 'Esperando su aprobación',
        self::ESTADO_EN_REPARACION => 'En reparación',
        self::ESTADO_LISTO => 'Listo para retirar',
        self::ESTADO_ENTREGADO => 'Entregado',
        self::ESTADO_CANCELADO => 'Cancelado',
    ];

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
            $orden->token_seguimiento ??= (string) Str::uuid();
            $orden->codigo_corto ??= self::generarCodigoCorto();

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
    /** Sin I, L, O ni U: no se confunden con 0 y 1 al escribirlos. */
    public const ALFABETO_CODIGO = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    /**
     * Código corto de diez caracteres que acompaña al QR para quien prefiera escribirlo.
     */
    public static function generarCodigoCorto(): string
    {
        do {
            $codigo = '';
            for ($i = 0; $i < 10; $i++) {
                $codigo .= self::ALFABETO_CODIGO[random_int(0, strlen(self::ALFABETO_CODIGO) - 1)];
            }
        } while (static::withoutGlobalScopes()->where('codigo_corto', $codigo)->exists());

        return $codigo;
    }

    /**
     * Busca una orden por el código largo (el del QR) o por el corto, sin importar mayúsculas, guiones ni espacios.
     * No filtra por taller: el cliente no tiene sesión de personal.
     */
    public static function porCodigo(string $texto): ?self
    {
        $texto = trim($texto);

        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $texto) === 1) {
            return static::withoutGlobalScopes()->whereNull('deleted_at')->where('token_seguimiento', strtolower($texto))->first();
        }

        $limpio = strtr(strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $texto)), ['O' => '0', 'I' => '1', 'L' => '1']);

        if (strlen($limpio) !== 10) {
            return null;
        }

        return static::withoutGlobalScopes()->whereNull('deleted_at')->where('codigo_corto', $limpio)->first();
    }

    /** El código corto para imprimir y leer: K7M2Q-9XA4B. */
    public function codigoCortoLegible(): string
    {
        $codigo = (string) $this->codigo_corto;

        return strlen($codigo) === 10 ? substr($codigo, 0, 5).'-'.substr($codigo, 5) : $codigo;
    }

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

        $cambio = null;

        DB::transaction(function () use ($nuevo, $anterior, $usuario, $comentario, &$cambio) {
            $this->estado = $nuevo;

            if ($nuevo === self::ESTADO_ENTREGADO) {
                $this->fecha_entrega = now();
                $this->garantia_hasta = $this->calcularGarantiaHasta();
            }

            $this->save();

            $cambio = OrdenEstado::create([
                'orden_servicio_id' => $this->id,
                'estado_anterior' => $anterior,
                'estado_nuevo' => $nuevo,
                'usuario_id' => $usuario->id,
                'comentario' => $comentario,
            ]);
        });

        $cliente = Cliente::withoutGlobalScopes()->find($this->cliente_id);

        if ($cliente !== null) {
            app(Notificador::class)->plantillaParaCliente('estado_'.$nuevo, $cliente, $this, [], 'estado:'.$this->id.':'.$cambio?->id);
        }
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
     * @return HasOne<AbandonoEquipo, $this>
     */
    public function abandono(): HasOne
    {
        return $this->hasOne(AbandonoEquipo::class, 'orden_servicio_id');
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
     * Agrega una nota a la orden. Las notas no se editan ni se borran.
     *
     * @throws DomainException
     */
    public function agregarNota(Usuario $usuario, string $texto, string $tipo = OrdenNota::TIPO_TECNICA): OrdenNota
    {
        if (trim($texto) === '') {
            throw new DomainException('La nota no puede estar vacía.');
        }

        if (! in_array($tipo, OrdenNota::TIPOS, true)) {
            throw new DomainException('El tipo de nota no es válido.');
        }

        return OrdenNota::create([
            'taller_id' => $this->taller_id,
            'orden_servicio_id' => $this->id,
            'usuario_id' => $usuario->id,
            'tipo' => $tipo,
            'texto' => $texto,
        ]);
    }

    /**
     * Costo de mano de obra de la orden: suma de las sesiones de trabajo ya cerradas.
     */
    public function costoManoObra(): float
    {
        return round((float) SesionTrabajo::withoutGlobalScopes()
            ->where('orden_servicio_id', $this->id)
            ->whereNotNull('fin')
            ->sum('costo_mano_obra'), 2);
    }

    /**
     * Horas trabajadas en la orden, según las sesiones cerradas.
     */
    public function horasTrabajadas(): float
    {
        $minutos = (int) SesionTrabajo::withoutGlobalScopes()
            ->where('orden_servicio_id', $this->id)
            ->whereNotNull('fin')
            ->sum('minutos');

        return round($minutos / 60, 2);
    }

    /**
     * Cotización de la que nació esta orden, si la hay.
     *
     * @return HasOne<Cotizacion, $this>
     */
    public function cotizacion(): HasOne
    {
        return $this->hasOne(Cotizacion::class, 'orden_servicio_id');
    }

    /**
     * @return HasMany<SesionTrabajo, $this>
     */
    public function sesiones(): HasMany
    {
        return $this->hasMany(SesionTrabajo::class)->orderBy('id');
    }

    /**
     * @return HasMany<OrdenNota, $this>
     */
    public function notas(): HasMany
    {
        return $this->hasMany(OrdenNota::class)->orderBy('id');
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

        app(Notificador::class)->paraUsuario(
            $tecnico,
            'orden_asignada',
            'Nueva orden asignada',
            "Le asignaron la orden {$this->numero}: {$this->falla_reportada}",
            $this,
            'asignacion:'.$this->id.':'.$tecnico->id.':'.now()->format('YmdHis'),
        );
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
