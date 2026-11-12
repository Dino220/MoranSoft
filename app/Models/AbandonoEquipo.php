<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Equipo que el cliente no retiró y que el taller declaró abandonado. Pasa por tres etapas:
 * EN_BODEGA (se espera), DESARMADO (se recuperaron repuestos al inventario) y CHATARRA (baja final).
 */
#[Fillable(['taller_id', 'sucursal_id', 'orden_servicio_id', 'estado', 'declarado_por_id', 'fecha_declaracion',
    'dias_sin_retirar', 'bodegaje_adeudado', 'fecha_desarme', 'fecha_chatarra', 'valor_chatarra', 'notas'])]
class AbandonoEquipo extends Model
{
    use PerteneceAUnTaller;

    public const EN_BODEGA = 'EN_BODEGA';

    public const DESARMADO = 'DESARMADO';

    public const CHATARRA = 'CHATARRA';

    protected $table = 'abandonos_equipo';

    protected function casts(): array
    {
        return [
            'fecha_declaracion' => 'datetime',
            'fecha_desarme' => 'datetime',
            'fecha_chatarra' => 'datetime',
            'bodegaje_adeudado' => 'decimal:2',
            'valor_chatarra' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<OrdenServicio, $this> */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }

    /** @return HasMany<AbandonoRepuesto, $this> */
    public function repuestos(): HasMany
    {
        return $this->hasMany(AbandonoRepuesto::class, 'abandono_id');
    }
}
