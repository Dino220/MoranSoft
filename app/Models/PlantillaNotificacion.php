<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Texto reutilizable de un aviso. Admite {cliente}, {orden}, {equipo}, {taller}, {dias}, {limite} y {monto}.
 */
#[Fillable(['taller_id', 'codigo', 'nombre', 'titulo', 'mensaje', 'automatica', 'activo'])]
class PlantillaNotificacion extends Model
{
    use PerteneceAUnTaller;

    protected $table = 'plantillas_notificacion';

    protected function casts(): array
    {
        return ['automatica' => 'boolean', 'activo' => 'boolean'];
    }
}
