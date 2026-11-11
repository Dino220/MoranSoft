<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Regla del agente de diagnóstico: si el cliente o el técnico describen ciertos síntomas,
 * sugiere una causa probable y una acción. Las reglas con taller nulo son la base global
 * y las de un taller solo las ve ese taller. Todo cambio queda auditado.
 */
#[Fillable(['taller_id', 'tipo_equipo_id', 'nombre', 'sintomas', 'causa_probable', 'accion_sugerida',
    'producto_sugerido_id', 'servicio_codigo', 'modo_precio', 'mano_obra_incluida', 'precio_fijo', 'reemplaza_id',
    'prioridad', 'activo'])]
class ReglaAgente extends Model
{
    use Auditable, PerteneceAUnTaller, SoftDeletes;

    /** Precio armado con la receta del servicio: insumos, insumos base, mano de obra y margen. */
    public const MODO_SERVICIO = 'servicio';

    /** El precio del repuesto con la mano de obra ya sumada, como lo cotiza el taller. */
    public const MODO_REPUESTO = 'repuesto';

    /** Una tarifa que el propietario fija a mano. */
    public const MODO_FIJO = 'fijo';

    /** @var array<string, string> */
    public const MODOS = [
        self::MODO_REPUESTO => 'Repuesto con mano de obra incluida',
        self::MODO_SERVICIO => 'Servicio calculado por costeo',
        self::MODO_FIJO => 'Tarifa fija',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'reglas_agente';

    /**
     * Valores por defecto del objeto, para que una regla nueva nazca activa y con prioridad media.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'activo' => true,
        'prioridad' => 5,
        'modo_precio' => self::MODO_SERVICIO,
    ];

    /**
     * Las reglas globales (taller nulo) son visibles para todos los talleres.
     */
    public function admiteCatalogoGlobal(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sintomas' => 'array',
            'prioridad' => 'integer',
            'mano_obra_incluida' => 'decimal:2',
            'precio_fijo' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<TipoEquipo, $this>
     */
    public function tipoEquipo(): BelongsTo
    {
        return $this->belongsTo(TipoEquipo::class);
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function productoSugerido(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_sugerido_id');
    }

    /**
     * Casos que ve un taller: los base (de todos) y los propios. Si el taller personalizó un caso base,
     * su copia reemplaza al original y el original deja de aparecerle.
     *
     * @return \Illuminate\Database\Eloquent\Builder<ReglaAgente>
     */
    public static function visiblesParaTaller(int $tallerId): \Illuminate\Database\Eloquent\Builder
    {
        return static::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where(fn ($consulta) => $consulta->whereNull('taller_id')->orWhere('taller_id', $tallerId))
            ->whereNotIn('id', fn ($sub) => $sub->select('reemplaza_id')->from('reglas_agente')
                ->where('taller_id', $tallerId)->whereNotNull('reemplaza_id')->whereNull('deleted_at'));
    }
}
