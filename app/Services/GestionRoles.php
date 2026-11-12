<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Roles propios del taller y sus permisos. Los roles del sistema (propietario, administrador…) no se tocan.
 * Nadie puede dar un permiso que no tiene, para que un rol no sirva de escalera hacia más poder.
 */
class GestionRoles
{
    /**
     * @param  array<int, string>  $codigos
     *
     * @throws AuthorizationException
     * @throws DomainException
     */
    public function crear(Usuario $actor, string $nombre, ?string $descripcion, array $codigos): Rol
    {
        $this->exigirPermiso($actor);
        $nombre = $this->normalizarNombre($nombre);
        $this->exigirNombreLibre($actor, $nombre, null);
        $permisos = $this->permisosAsignables($actor, $codigos);

        return DB::transaction(function () use ($actor, $nombre, $descripcion, $permisos) {
            $rol = Rol::create(['taller_id' => $actor->taller_id, 'nombre' => $nombre, 'descripcion' => $descripcion, 'es_sistema' => false]);
            $rol->permisos()->sync($permisos->pluck('id')->all());

            $this->registrar($actor, $rol, 'CREAR_ROL', 'Permisos: '.$permisos->pluck('codigo')->implode(', '));

            return $rol;
        });
    }

    /**
     * @param  array<int, string>  $codigos
     *
     * @throws AuthorizationException
     * @throws DomainException
     */
    public function actualizar(Usuario $actor, Rol $rol, string $nombre, ?string $descripcion, array $codigos): void
    {
        $this->exigirPermiso($actor);
        $this->exigirEditable($actor, $rol);
        $nombre = $this->normalizarNombre($nombre);
        $this->exigirNombreLibre($actor, $nombre, $rol);
        $permisos = $this->permisosAsignables($actor, $codigos);

        DB::transaction(function () use ($actor, $rol, $nombre, $descripcion, $permisos) {
            $antes = $rol->permisos()->pluck('codigo')->all();
            $rol->update(['nombre' => $nombre, 'descripcion' => $descripcion]);
            $rol->permisos()->sync($permisos->pluck('id')->all());

            $despues = $permisos->pluck('codigo')->all();
            $agregados = implode(', ', array_diff($despues, $antes)) ?: 'ninguno';
            $quitados = implode(', ', array_diff($antes, $despues)) ?: 'ninguno';
            $this->registrar($actor, $rol, 'ACTUALIZAR_ROL', "Agregados: {$agregados}. Quitados: {$quitados}");
        });
    }

    /**
     * @throws AuthorizationException
     * @throws DomainException
     */
    public function eliminar(Usuario $actor, Rol $rol): void
    {
        $this->exigirPermiso($actor);
        $this->exigirEditable($actor, $rol);

        if ($rol->usuarios()->withoutGlobalScopes()->exists()) {
            throw new DomainException('El rol tiene usuarios asignados. Cámbieles el rol antes de eliminarlo.');
        }

        DB::transaction(function () use ($actor, $rol) {
            $this->registrar($actor, $rol, 'ELIMINAR_ROL', $rol->nombre);
            $rol->permisos()->detach();
            $rol->delete();
        });
    }

    /**
     * @throws AuthorizationException
     */
    private function exigirPermiso(Usuario $actor): void
    {
        if (! $actor->tienePermiso('roles.gestionar')) {
            throw new AuthorizationException('No tiene permiso para gestionar roles.');
        }
    }

    /**
     * @throws DomainException
     */
    private function exigirEditable(Usuario $actor, Rol $rol): void
    {
        if ($rol->es_sistema || $rol->taller_id === null) {
            throw new DomainException('Los roles del sistema no se pueden modificar.');
        }

        if ($rol->taller_id !== $actor->taller_id) {
            throw new DomainException('El rol pertenece a otro taller.');
        }
    }

    /**
     * @throws DomainException
     */
    private function normalizarNombre(string $nombre): string
    {
        $nombre = mb_strtoupper(trim((string) preg_replace('/\s+/', ' ', $nombre)));

        if ($nombre === '') {
            throw new DomainException('El rol necesita un nombre.');
        }

        return mb_substr($nombre, 0, 50);
    }

    /**
     * @throws DomainException
     */
    private function exigirNombreLibre(Usuario $actor, string $nombre, ?Rol $actual): void
    {
        $existe = Rol::query()
            ->where('nombre', $nombre)
            ->where(fn ($q) => $q->whereNull('taller_id')->orWhere('taller_id', $actor->taller_id))
            ->when($actual, fn ($q) => $q->where('id', '!=', $actual->id))
            ->exists();

        if ($existe) {
            throw new DomainException('Ya existe un rol con ese nombre.');
        }
    }

    /**
     * @param  array<int, string>  $codigos
     * @return Collection<int, Permiso>
     *
     * @throws DomainException
     */
    private function permisosAsignables(Usuario $actor, array $codigos): Collection
    {
        $permisos = Permiso::query()->whereIn('codigo', $codigos)->get();

        if ($permisos->count() !== count(array_unique($codigos))) {
            throw new DomainException('Alguno de los permisos elegidos no existe.');
        }

        foreach ($permisos as $permiso) {
            if (! $actor->tienePermiso($permiso->codigo)) {
                throw new DomainException("No puede dar el permiso «{$permiso->descripcion}» porque usted no lo tiene.");
            }
        }

        return $permisos;
    }

    private function registrar(Usuario $actor, Rol $rol, string $accion, ?string $motivo): void
    {
        Auditoria::create([
            'taller_id' => $actor->taller_id,
            'usuario_id' => $actor->id,
            'accion' => $accion,
            'tabla' => 'roles',
            'registro_id' => $rol->id,
            'motivo' => $motivo === null ? null : mb_substr($motivo, 0, 255),
            'evento_id' => (string) Str::uuid(),
            'ip' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
            'fecha' => now(),
        ]);
    }
}
