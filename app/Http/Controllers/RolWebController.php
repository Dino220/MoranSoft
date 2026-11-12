<?php

namespace App\Http\Controllers;

use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\GestionRoles;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class RolWebController extends Controller
{
    public function index(Request $request): View
    {
        $roles = Rol::query()
            ->where(fn ($q) => $q->whereNull('taller_id')->orWhere('taller_id', $request->user()->taller_id))
            ->withCount('permisos')
            ->orderByDesc('es_sistema')->orderBy('nombre')
            ->get();

        $usuarios = Usuario::query()->selectRaw('rol_id, count(*) as total')->groupBy('rol_id')->pluck('total', 'rol_id');

        return view('roles.index', ['roles' => $roles, 'usuarios' => $usuarios, 'totalPermisos' => Permiso::count()]);
    }

    public function create(): View
    {
        return view('roles.form', ['rol' => null, 'modulos' => $this->modulos(), 'marcados' => []]);
    }

    public function store(Request $request, GestionRoles $roles): RedirectResponse
    {
        $datos = $this->validar($request);

        try {
            $roles->crear($request->user(), $datos['nombre'], $datos['descripcion'] ?? null, $datos['permisos'] ?? []);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['accion' => $e->getMessage()]);
        }

        return redirect()->route('roles.index')->with('exito', 'Rol creado.');
    }

    public function edit(Request $request, int $id): View
    {
        $rol = Rol::with('permisos')->findOrFail($id);
        abort_if($rol->taller_id !== null && $rol->taller_id !== $request->user()->taller_id, 404);

        return view('roles.form', ['rol' => $rol, 'modulos' => $this->modulos(), 'marcados' => $rol->permisos->pluck('codigo')->all()]);
    }

    public function update(Request $request, int $id, GestionRoles $roles): RedirectResponse
    {
        $datos = $this->validar($request);

        try {
            $roles->actualizar($request->user(), Rol::findOrFail($id), $datos['nombre'], $datos['descripcion'] ?? null, $datos['permisos'] ?? []);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['accion' => $e->getMessage()]);
        }

        return redirect()->route('roles.index')->with('exito', 'Rol actualizado.');
    }

    public function destroy(Request $request, int $id, GestionRoles $roles): RedirectResponse
    {
        try {
            $roles->eliminar($request->user(), Rol::findOrFail($id));
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return redirect()->route('roles.index')->with('exito', 'Rol eliminado.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:50'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'permisos' => ['nullable', 'array'],
            'permisos.*' => ['string', 'max:60'],
        ]);
    }

    /**
     * @return Collection<string, Collection<int, Permiso>>
     */
    private function modulos(): Collection
    {
        return Permiso::query()->orderBy('modulo')->orderBy('codigo')->get()->groupBy('modulo');
    }
}
