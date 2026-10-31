<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UsuarioWebController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', [
            'usuarios' => Usuario::with('rol')->orderBy('nombres')->get(),
        ]);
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
