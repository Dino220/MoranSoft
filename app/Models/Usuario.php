<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['taller_id', 'rol_id', 'cedula', 'nombres', 'apellidos', 'email', 'telefono', 'password', 'especialidad', 'costo_hora', 'activo'])]
#[Hidden(['password', 'remember_token'])]
class Usuario extends Authenticatable
{
    /** @use HasFactory<UsuarioFactory> */
    use Auditable, HasFactory, Notifiable, PerteneceAUnTaller, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'usuarios';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'activo' => 'boolean',
            'costo_hora' => 'decimal:2',
            'ultimo_acceso' => 'datetime',
            'bloqueado_hasta' => 'datetime',
        ];
    }

    /**
     * Get the full name, used by the authentication views.
     */
    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => trim("{$this->nombres} {$this->apellidos}"));
    }

    /** Intentos fallidos permitidos antes de bloquear la cuenta. */
    public const MAX_INTENTOS = 5;

    /** Minutos que dura el bloqueo automático. */
    public const MINUTOS_BLOQUEO = 15;

    /**
     * Determine whether the account is currently locked.
     */
    public function estaBloqueado(): bool
    {
        return $this->bloqueado_hasta !== null && $this->bloqueado_hasta->isFuture();
    }

    /**
     * Register a failed login and lock the account when the limit is reached.
     */
    public function registrarIntentoFallido(): void
    {
        $this->intentos_fallidos++;

        if ($this->intentos_fallidos >= self::MAX_INTENTOS) {
            $this->bloqueado_hasta = now()->addMinutes(self::MINUTOS_BLOQUEO);
            $this->intentos_fallidos = 0;
        }

        $this->save();
    }

    /**
     * Reset the lock counters after a successful login.
     */
    public function registrarAcceso(): void
    {
        $this->forceFill([
            'intentos_fallidos' => 0,
            'bloqueado_hasta' => null,
            'ultimo_acceso' => now(),
        ])->save();
    }

    /**
     * Unlock the account before the automatic timeout (used by the owner).
     */
    public function desbloquear(): void
    {
        $this->forceFill([
            'intentos_fallidos' => 0,
            'bloqueado_hasta' => null,
        ])->save();
    }

    /** Códigos de permiso del rol, cargados una sola vez por instancia. */
    private ?array $codigosDePermisos = null;

    /**
     * Indica si el usuario puede realizar una acción. Una cuenta desactivada no tiene ningún permiso,
     * y el propietario tiene todos, incluidos los que se agreguen después.
     */
    public function tienePermiso(string $codigo): bool
    {
        if (! $this->activo || $this->rol === null) {
            return false;
        }

        if ($this->rol->es_sistema && $this->rol->nombre === Rol::PROPIETARIO) {
            return true;
        }

        $this->codigosDePermisos ??= $this->rol->permisos()->pluck('codigo')->all();

        return in_array($codigo, $this->codigosDePermisos, true);
    }

    /**
     * Descarta los permisos guardados en memoria, por ejemplo después de cambiar el rol del usuario.
     */
    public function olvidarPermisos(): void
    {
        $this->codigosDePermisos = null;
        $this->unsetRelation('rol');
    }

    /**
     * Get the role assigned to the user.
     *
     * @return BelongsTo<Rol, $this>
     */
    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    /**
     * Get the branches where the user works.
     *
     * @return BelongsToMany<Sucursal, $this>
     */
    public function sucursales(): BelongsToMany
    {
        return $this->belongsToMany(Sucursal::class, 'usuario_sucursal', 'usuario_id', 'sucursal_id')
            ->withPivot('es_principal');
    }

    /**
     * Get the workshop this record belongs to.
     *
     * @return BelongsTo<Taller, $this>
     */
    public function taller(): BelongsTo
    {
        return $this->belongsTo(Taller::class);
    }
}
