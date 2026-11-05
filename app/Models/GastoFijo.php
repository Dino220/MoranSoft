<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Gasto fijo mensual del taller (no se asocia a una reparación). Sirve para el punto de equilibrio.
 */
#[Fillable(['taller_id', 'concepto', 'monto_mensual', 'activo'])]
class GastoFijo extends Model
{
    use Auditable, PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'gastos_fijos';

    protected function casts(): array
    {
        return [
            'monto_mensual' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }
}
