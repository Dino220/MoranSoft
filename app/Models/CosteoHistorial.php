<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Foto del costeo de un servicio en un momento dado, para ver cómo evoluciona su costo y su precio.
 */
#[Fillable(['taller_id', 'servicio_id', 'sucursal_id', 'usuario_id', 'motivo', 'metodo_costo', 'costo_insumos', 'merma',
    'costo_mano_obra', 'costo_indirecto', 'costo_total', 'margen_porcentaje', 'precio_sugerido'])]
class CosteoHistorial extends Model
{
    use PerteneceAUnTaller;

    protected $table = 'costeo_historial';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'costo_insumos' => 'decimal:2', 'merma' => 'decimal:2', 'costo_mano_obra' => 'decimal:2',
            'costo_indirecto' => 'decimal:2', 'costo_total' => 'decimal:2', 'precio_sugerido' => 'decimal:2',
            'margen_porcentaje' => 'decimal:2', 'created_at' => 'datetime',
        ];
    }
}
