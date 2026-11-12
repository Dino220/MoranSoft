<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aviso para un cliente (app del cliente) o para una persona del taller (app del personal).
 */
#[Fillable(['taller_id', 'cliente_id', 'usuario_id', 'tipo', 'titulo', 'mensaje', 'orden_servicio_id', 'cotizacion_id',
    'enviada_por_id', 'clave_unica', 'leida_at', 'push_enviado_at'])]
class Notificacion extends Model
{
    use PerteneceAUnTaller;

    protected $table = 'notificaciones';

    protected function casts(): array
    {
        return ['leida_at' => 'datetime', 'push_enviado_at' => 'datetime'];
    }

    /** @return BelongsTo<Cliente, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /** @return BelongsTo<OrdenServicio, $this> */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }

    /** @return BelongsTo<Usuario, $this> */
    public function enviadaPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'enviada_por_id');
    }
}
