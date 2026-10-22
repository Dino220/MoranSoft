<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['archivo', 'tamano_bytes', 'sha256', 'estado', 'mensaje', 'usuario_id'])]
class Respaldo extends Model
{
    public const EXITOSO = 'EXITOSO';

    public const FALLIDO = 'FALLIDO';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'respaldos';

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
