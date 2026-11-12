<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SucursalWebController extends Controller
{
    public function index(): View
    {
        return view('sucursales.index', [
            'sucursales' => Sucursal::query()->withCount('usuarios')->orderByDesc('es_matriz')->orderBy('nombre')->get(),
        ]);
    }

    public function create(): View
    {
        return view('sucursales.form', ['sucursal' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request, null);

        $sucursal = DB::transaction(function () use ($datos, $request) {
            $sucursal = Sucursal::create($datos + ['taller_id' => $request->user()->taller_id, 'activo' => true]);

            if ($sucursal->es_matriz) {
                $this->dejarSoloUnaMatriz($sucursal);
            }

            // Quien la crea queda asignado, para verla al cotizar y registrar órdenes.
            $request->user()->sucursales()->syncWithoutDetaching([$sucursal->id => ['es_principal' => false]]);

            return $sucursal;
        });

        return redirect()->route('sucursales.index')->with('exito', 'Sucursal "'.$sucursal->nombre.'" creada.');
    }

    public function edit(int $id): View
    {
        return view('sucursales.form', ['sucursal' => Sucursal::findOrFail($id)]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $sucursal = Sucursal::findOrFail($id);
        $datos = $this->validar($request, $sucursal);

        DB::transaction(function () use ($sucursal, $datos) {
            $sucursal->update($datos);

            if ($sucursal->es_matriz) {
                $this->dejarSoloUnaMatriz($sucursal);
            }
        });

        return redirect()->route('sucursales.index')->with('exito', 'Sucursal actualizada.');
    }

    public function alternarActivo(int $id): RedirectResponse
    {
        $sucursal = Sucursal::findOrFail($id);

        if ($sucursal->activo) {
            if (Sucursal::query()->where('activo', true)->count() <= 1) {
                return back()->withErrors(['accion' => 'Debe quedar al menos una sucursal activa.']);
            }

            if ($sucursal->es_matriz) {
                return back()->withErrors(['accion' => 'Para desactivar la matriz, primero marque otra sucursal como matriz.']);
            }
        }

        $sucursal->forceFill(['activo' => ! $sucursal->activo])->save();

        return back()->with('exito', $sucursal->activo ? 'Sucursal activada.' : 'Sucursal desactivada.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request, ?Sucursal $sucursal): array
    {
        // El código se guarda en mayúsculas; se normaliza antes de validar para detectar repetidos como "mat" y "MAT".
        $request->merge(['codigo' => strtoupper(trim((string) $request->input('codigo')))]);

        $datos = $request->validate([
            'codigo' => [
                'required', 'string', 'max:10', 'alpha_dash',
                Rule::unique('sucursales', 'codigo')->where('taller_id', $request->user()->taller_id)->ignore($sucursal?->id),
            ],
            'nombre' => ['required', 'string', 'max:100'],
            'direccion' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:15'],
            'email' => ['nullable', 'email', 'max:100'],
        ], [
            'codigo.unique' => 'Ya existe una sucursal con ese código.',
            'codigo.alpha_dash' => 'El código solo puede tener letras, números y guiones.',
        ]);

        $datos['es_matriz'] = $request->boolean('es_matriz');

        return $datos;
    }

    private function dejarSoloUnaMatriz(Sucursal $matriz): void
    {
        Sucursal::query()->where('id', '!=', $matriz->id)->where('es_matriz', true)->update(['es_matriz' => false]);
    }
}
