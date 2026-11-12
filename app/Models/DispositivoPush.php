<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Teléfono registrado para recibir notificaciones push (token de Firebase).
 */
#[Fillable(['taller_id', 'cliente_id', 'usuario_id', 'token', 'plataforma', 'ultimo_uso_at'])]
class DispositivoPush extends Model
{
    use PerteneceAUnTaller;

    protected $table = 'dispositivos_push';

    protected function casts(): array
    {
        return ['ultimo_uso_at' => 'datetime'];
    }
}
