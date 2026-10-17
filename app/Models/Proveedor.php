<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['taller_id', 'nombre', 'ruc', 'telefono', 'email', 'direccion', 'activo'])]
class Proveedor extends Model
{
    use Auditable, PerteneceAUnTaller, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'proveedores';

    /**
     * Sucursales que trabajan con este proveedor, con sus condiciones propias.
     *
     * @return BelongsToMany<Sucursal, $this>
     */
    public function sucursales(): BelongsToMany
    {
        return $this->belongsToMany(Sucursal::class, 'proveedor_sucursal')
            ->withPivot(['condiciones_pago', 'plazo_entrega_dias', 'es_principal'])
            ->withTimestamps();
    }
}
