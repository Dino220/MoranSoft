<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Elementos que se revisan al recibir un equipo según su tipo (control, cables, soporte...).
 */
#[Fillable(['taller_id', 'tipo_equipo_id', 'nombre', 'activo'])]
class ChecklistItemEquipo extends Model
{
    use Auditable, PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'checklist_items_equipo';

    /**
     * Los elementos base (taller nulo) sirven a todos los talleres.
     */
    public function admiteCatalogoGlobal(): bool
    {
        return true;
    }

    /**
     * @return BelongsTo<TipoEquipo, $this>
     */
    public function tipoEquipo(): BelongsTo
    {
        return $this->belongsTo(TipoEquipo::class);
    }
}
