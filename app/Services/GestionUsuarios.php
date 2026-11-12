<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Usuario;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Altas, cambios de rol, desactivación y desbloqueo de cuentas. Solo quien tenga el permiso
 * usuarios.gestionar puede hacerlo, y solo sobre usuarios de su propio taller.
 */
class GestionUsuarios
{
    /**
     * Crea un usuario en el taller de quien lo registra.
     *
     * @param  array{rol_id: int, cedula: string, nombres: string, apellidos: string, email: string, password: string, telefono?: ?string, especialidad?: ?string, costo_hora?: float|int|string|null}  $datos
     *
     * @throws AuthorizationException
     * @throws DomainException
     */
    public function crear(Usuario $actor, array $datos): Usuario
    {
        $this->exigirPermiso($actor);
        $rol = $this->rolAsignable($actor, (int) $datos['rol_id']);

        if (Usuario::withoutGlobalScopes()->withTrashed()->where('email', $datos['email'])->exists()) {
            throw new DomainException('Ya existe una cuenta con ese correo.');
        }

        if (Usuario::withoutGlobalScopes()->withTrashed()
            ->where('taller_id', $actor->taller_id)->where('cedula', $datos['cedula'])->exists()) {
            throw new DomainException('Ya existe un usuario con esa cédula en este taller.');
        }

        return DB::transaction(function () use ($actor, $datos, $rol) {
            $usuario = Usuario::create([
                'taller_id' => $actor->taller_id,
                'rol_id' => $rol->id,
                'cedula' => $datos['cedula'],
                'nombres' => $datos['nombres'],
                'apellidos' => $datos['apellidos'],
                'email' => $datos['email'],
                'telefono' => $datos['telefono'] ?? null,
                'password' => $datos['password'],
                'especialidad' => $datos['especialidad'] ?? null,
                'costo_hora' => $datos['costo_hora'] ?? null,
                'activo' => true,
            ]);

            $this->registrar($actor, $usuario, 'CREAR_USUARIO', 'Rol asignado: '.$rol->nombre);

            return $usuario;
        });
    }

    /**
     * Cambia el rol de un usuario. No se puede cambiar el propio rol ni dejar al taller sin propietario.
     *
     * @throws AuthorizationException
     * @throws DomainException
     */
    public function cambiarRol(Usuario $actor, Usuario $objetivo, int $rolId): void
    {
        $this->exigirPermiso($actor);
        $this->exigirMismoTaller($actor, $objetivo);

        if ($actor->is($objetivo)) {
            throw new DomainException('No puede cambiar su propio rol.');
        }

        $rol = $this->rolAsignable($actor, $rolId);

        if ($this->esPropietario($objetivo) && $rol->nombre !== Rol::PROPIETARIO) {
            $this->exigirOtroPropietario($objetivo);
        }

        DB::transaction(function () use ($actor, $objetivo, $rol) {
            $anterior = $objetivo->rol?->nombre;

            $objetivo->update(['rol_id' => $rol->id]);
            $objetivo->olvidarPermisos();

            $this->registrar($actor, $objetivo, 'CAMBIAR_ROL', "De {$anterior} a {$rol->nombre}");
        });
    }

    /**
     * Desactiva una cuenta. No se puede desactivar la propia ni la del último propietario activo.
     *
     * @throws AuthorizationException
     * @throws DomainException
     */
    public function desactivar(Usuario $actor, Usuario $objetivo, string $motivo): void
    {
        $this->exigirPermiso($actor);
        $this->exigirMismoTaller($actor, $objetivo);

        if ($actor->is($objetivo)) {
            throw new DomainException('No puede desactivar su propia cuenta.');
        }

        if (trim($motivo) === '') {
            throw new DomainException('La desactivación necesita un motivo.');
        }

        if ($this->esPropietario($objetivo)) {
            $this->exigirOtroPropietario($objetivo);
        }

        DB::transaction(function () use ($actor, $objetivo, $motivo) {
            $objetivo->update(['activo' => false]);

            $this->registrar($actor, $objetivo, 'DESACTIVAR_USUARIO', $motivo);
        });
    }

    /**
     * Vuelve a activar una cuenta desactivada.
     *
     * @throws AuthorizationException
     * @throws DomainException
     */
    public function reactivar(Usuario $actor, Usuario $objetivo): void
    {
        $this->exigirPermiso($actor);
        $this->exigirMismoTaller($actor, $objetivo);

        DB::transaction(function () use ($actor, $objetivo) {
            $objetivo->update(['activo' => true]);

            $this->registrar($actor, $objetivo, 'REACTIVAR_USUARIO', null);
        });
    }

    /**
     * Desbloquea una cuenta bloqueada por intentos fallidos, sin esperar los 15 minutos.
     *
     * @throws AuthorizationException
     * @throws DomainException
     */
    public function desbloquear(Usuario $actor, Usuario $objetivo): void
    {
        $this->exigirPermiso($actor);
        $this->exigirMismoTaller($actor, $objetivo);

        DB::transaction(function () use ($actor, $objetivo) {
            $objetivo->desbloquear();

            $this->registrar($actor, $objetivo, 'DESBLOQUEAR_CUENTA', null);
        });
    }

    /**
     * Cambia los datos personales y de contacto de un usuario del taller.
     *
     * @param  array{nombres: string, apellidos: string, email: string, telefono?: ?string, especialidad?: ?string, costo_hora?: float|int|string|null}  $datos
     *
     * @throws AuthorizationException
     * @throws DomainException
     */
    public function actualizarDatos(Usuario $actor, Usuario $objetivo, array $datos): void
    {
        $this->exigirPermiso($actor);
        $this->exigirMismoTaller($actor, $objetivo);

        if (Usuario::withoutGlobalScopes()->withTrashed()->where('email', $datos['email'])->where('id', '!=', $objetivo->id)->exists()) {
            throw new DomainException('Ya existe una cuenta con ese correo.');
        }

        DB::transaction(function () use ($actor, $objetivo, $datos) {
            $objetivo->update([
                'nombres' => $datos['nombres'],
                'apellidos' => $datos['apellidos'],
                'email' => $datos['email'],
                'telefono' => $datos['telefono'] ?? null,
                'especialidad' => $datos['especialidad'] ?? null,
                'costo_hora' => $datos['costo_hora'] ?? null,
            ]);

            $this->registrar($actor, $objetivo, 'ACTUALIZAR_USUARIO', 'Datos personales actualizados');
        });
    }

    /**
     * Define en qué sucursales trabaja el usuario y cuál es la principal. Debe tener al menos una.
     *
     * @param  array<int, int>  $sucursalIds
     *
     * @throws AuthorizationException
     * @throws DomainException
     */
    public function asignarSucursales(Usuario $actor, Usuario $objetivo, array $sucursalIds, ?int $principalId = null): void
    {
        $this->exigirPermiso($actor);
        $this->exigirMismoTaller($actor, $objetivo);

        $ids = array_values(array_unique(array_map('intval', $sucursalIds)));

        if ($ids === []) {
            throw new DomainException('Asigne al menos una sucursal.');
        }

        $validas = Sucursal::withoutGlobalScopes()->where('taller_id', $actor->taller_id)->whereIn('id', $ids)->pluck('id')->all();

        if (count($validas) !== count($ids)) {
            throw new DomainException('Alguna sucursal no existe o es de otro taller.');
        }

        $principalId = in_array($principalId, $ids, true) ? $principalId : $ids[0];

        DB::transaction(function () use ($actor, $objetivo, $ids, $principalId) {
            $objetivo->sucursales()->sync(collect($ids)->mapWithKeys(fn ($id) => [$id => ['es_principal' => $id === $principalId]])->all());

            $this->registrar($actor, $objetivo, 'ASIGNAR_SUCURSALES', 'Sucursales: '.implode(', ', $ids).' (principal '.$principalId.')');
        });
    }

    /**
     * Pone una contraseña nueva a la cuenta de un usuario del taller.
     *
     * @throws AuthorizationException
     * @throws DomainException
     */
    public function restablecerPassword(Usuario $actor, Usuario $objetivo, string $password): void
    {
        $this->exigirPermiso($actor);
        $this->exigirMismoTaller($actor, $objetivo);

        if (mb_strlen($password) < 8) {
            throw new DomainException('La contraseña debe tener al menos 8 caracteres.');
        }

        DB::transaction(function () use ($actor, $objetivo, $password) {
            $objetivo->update(['password' => $password]);

            $this->registrar($actor, $objetivo, 'RESTABLECER_PASSWORD', null);
        });
    }

    /**
     * @throws AuthorizationException
     */
    private function exigirPermiso(Usuario $actor): void
    {
        if (! $actor->tienePermiso('usuarios.gestionar')) {
            throw new AuthorizationException('No tiene permiso para gestionar usuarios.');
        }
    }

    /**
     * @throws DomainException
     */
    private function exigirMismoTaller(Usuario $actor, Usuario $objetivo): void
    {
        if ($actor->taller_id !== $objetivo->taller_id) {
            throw new DomainException('El usuario pertenece a otro taller.');
        }
    }

    /**
     * Un rol se puede asignar si es global o del mismo taller. El de propietario, solo lo asigna un propietario.
     *
     * @throws DomainException
     */
    private function rolAsignable(Usuario $actor, int $rolId): Rol
    {
        $rol = Rol::query()->find($rolId);

        if ($rol === null || ($rol->taller_id !== null && $rol->taller_id !== $actor->taller_id)) {
            throw new DomainException('El rol no existe o no está disponible para este taller.');
        }

        if ($rol->nombre === Rol::PROPIETARIO && ! $this->esPropietario($actor)) {
            throw new DomainException('Solo un propietario puede asignar el rol de propietario.');
        }

        return $rol;
    }

    private function esPropietario(Usuario $usuario): bool
    {
        return $usuario->rol?->nombre === Rol::PROPIETARIO && (bool) $usuario->rol?->es_sistema;
    }

    /**
     * Evita que el taller se quede sin ningún propietario activo.
     *
     * @throws DomainException
     */
    private function exigirOtroPropietario(Usuario $objetivo): void
    {
        $otros = Usuario::withoutGlobalScopes()
            ->where('taller_id', $objetivo->taller_id)
            ->where('activo', true)
            ->where('id', '!=', $objetivo->id)
            ->whereHas('rol', fn ($consulta) => $consulta->where('nombre', Rol::PROPIETARIO)->where('es_sistema', true))
            ->count();

        if ($otros === 0) {
            throw new DomainException('El taller debe conservar al menos un propietario activo.');
        }
    }

    /**
     * Deja constancia de quién hizo la gestión, sobre quién y por qué.
     */
    private function registrar(Usuario $actor, Usuario $objetivo, string $accion, ?string $motivo): void
    {
        Auditoria::create([
            'taller_id' => $actor->taller_id,
            'usuario_id' => $actor->id,
            'accion' => $accion,
            'tabla' => 'usuarios',
            'registro_id' => $objetivo->id,
            'motivo' => $motivo === null ? null : mb_substr($motivo, 0, 255),
            'evento_id' => (string) Str::uuid(),
            'ip' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
            'fecha' => now(),
        ]);
    }
}
