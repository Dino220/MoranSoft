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
    'producto_sugerido_id', 'servicio_codigo', 'prioridad', 'activo'])]
class ReglaAgente extends Model
{
    use Auditable, PerteneceAUnTaller, SoftDeletes;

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
}
