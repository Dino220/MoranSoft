<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cuenta con la que un cliente entra a la app móvil para ver sus reparaciones.
 * Es independiente de los usuarios del taller (personal).
 */
#[Fillable(['cliente_id', 'email', 'password', 'activo'])]
#[Hidden(['password'])]
class CuentaCliente extends Model
{
    public const MAX_INTENTOS = 5;

    public const MINUTOS_BLOQUEO = 15;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'cuentas_cliente';

    /**
     * Valores por defecto de una cuenta nueva.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['activo' => true];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'activo' => 'boolean',
            'bloqueado_hasta' => 'datetime',
            'ultimo_acceso' => 'datetime',
        ];
    }

    public function estaBloqueada(): bool
    {
        return $this->bloqueado_hasta !== null && $this->bloqueado_hasta->isFuture();
    }

    public function registrarIntentoFallido(): void
    {
        $this->intentos_fallidos++;

        if ($this->intentos_fallidos >= self::MAX_INTENTOS) {
            $this->bloqueado_hasta = now()->addMinutes(self::MINUTOS_BLOQUEO);
            $this->intentos_fallidos = 0;
        }

        $this->save();
    }

    public function registrarAcceso(): void
    {
        $this->forceFill(['intentos_fallidos' => 0, 'bloqueado_hasta' => null, 'ultimo_acceso' => now()])->save();
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class)->withoutGlobalScopes()->withTrashed();
    }
}
