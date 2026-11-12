<?php

namespace App\Http\Controllers;

use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Usuario;
use App\Services\GestionUsuarios;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UsuarioWebController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', [
            'usuarios' => Usuario::with(['rol', 'sucursales:id,codigo'])->orderBy('nombres')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('usuarios.form', $this->opciones($request) + ['usuario' => null, 'asignadas' => [], 'principal' => null]);
    }

    public function store(Request $request, GestionUsuarios $gestion): RedirectResponse
    {
        $datos = $request->validate([
            'cedula' => ['required', 'digits:10'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'rol_id' => ['required', 'integer'],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'especialidad' => ['nullable', 'string', 'max:100'],
            'costo_hora' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'sucursales' => ['required', 'array', 'min:1'],
            'sucursales.*' => ['integer'],
            'principal' => ['nullable', 'integer'],
        ], ['sucursales.required' => 'Asigne al menos una sucursal.']);

        try {
            $usuario = $gestion->crear($request->user(), $datos);
            $gestion->asignarSucursales($request->user(), $usuario, $datos['sucursales'], isset($datos['principal']) ? (int) $datos['principal'] : null);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['accion' => $e->getMessage()]);
        }

        return redirect()->route('usuarios.index')->with('exito', 'Usuario creado.');
    }

    public function edit(Request $request, int $id): View
    {
        $usuario = Usuario::with('sucursales')->findOrFail($id);

        return view('usuarios.form', $this->opciones($request) + [
            'usuario' => $usuario,
            'asignadas' => $usuario->sucursales->pluck('id')->all(),
            'principal' => $usuario->sucursales->firstWhere('pivot.es_principal', true)?->id,
        ]);
    }

    public function update(Request $request, int $id, GestionUsuarios $gestion): RedirectResponse
    {
        $datos = $request->validate([
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'rol_id' => ['required', 'integer'],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'especialidad' => ['nullable', 'string', 'max:100'],
            'costo_hora' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'sucursales' => ['required', 'array', 'min:1'],
            'sucursales.*' => ['integer'],
            'principal' => ['nullable', 'integer'],
        ], ['sucursales.required' => 'Asigne al menos una sucursal.']);

        $usuario = Usuario::findOrFail($id);

        try {
            $gestion->actualizarDatos($request->user(), $usuario, $datos);

            if ((int) $datos['rol_id'] !== $usuario->rol_id) {
                $gestion->cambiarRol($request->user(), $usuario, (int) $datos['rol_id']);
            }

            $gestion->asignarSucursales($request->user(), $usuario, $datos['sucursales'], isset($datos['principal']) ? (int) $datos['principal'] : null);

            if (! empty($datos['password'])) {
                $gestion->restablecerPassword($request->user(), $usuario, $datos['password']);
            }
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['accion' => $e->getMessage()]);
        }

        return redirect()->route('usuarios.index')->with('exito', 'Usuario actualizado.');
    }

    /**
     * @return array{roles: Collection<int, Rol>, sucursales: Collection<int, Sucursal>}
     */
    private function opciones(Request $request): array
    {
        return [
            'roles' => Rol::query()->where(fn ($q) => $q->whereNull('taller_id')->orWhere('taller_id', $request->user()->taller_id))->orderBy('nombre')->get(),
            'sucursales' => Sucursal::query()->where('activo', true)->orderBy('nombre')->get(),
        ];
    }

    public function desbloquear(int $id): RedirectResponse
    {
        Usuario::findOrFail($id)->desbloquear();

        return back()->with('exito', 'La cuenta quedó desbloqueada.');
    }

    public function alternarActivo(Request $request, int $id): RedirectResponse
    {
        $usuario = Usuario::findOrFail($id);

        if ($usuario->id === $request->user()->id) {
            return back()->withErrors(['accion' => 'No puede desactivar su propia cuenta.']);
        }

        $usuario->forceFill(['activo' => ! $usuario->activo])->save();

        return back()->with('exito', $usuario->activo ? 'Cuenta activada.' : 'Cuenta desactivada.');
    }
}
