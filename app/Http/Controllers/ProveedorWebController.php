<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\Proveedor;
use App\Models\Sucursal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProveedorWebController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('q', ''));

        $proveedores = Proveedor::query()
            ->with('sucursales:id,codigo')
            ->withCount('sucursales')
            ->when($buscar !== '', fn ($q) => $q->where(fn ($i) => $i
                ->where('nombre', 'like', "%{$buscar}%")
                ->orWhere('ruc', 'like', "%{$buscar}%")))
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get();

        $compras = Compra::query()
            ->whereIn('proveedor_id', $proveedores->pluck('id'))
            ->selectRaw('proveedor_id, count(*) as total, max(created_at) as ultima')
            ->groupBy('proveedor_id')
            ->get()
            ->keyBy('proveedor_id');

        return view('proveedores.index', compact('proveedores', 'compras', 'buscar'));
    }

    public function create(): View
    {
        return view('proveedores.form', ['proveedor' => null, 'sucursales' => Sucursal::where('activo', true)->orderBy('nombre')->get(), 'asignadas' => []]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request, null);

        $proveedor = DB::transaction(function () use ($datos, $request) {
            $proveedor = Proveedor::create($datos + ['taller_id' => $request->user()->taller_id, 'activo' => true]);
            $this->guardarSucursales($proveedor, $request);

            return $proveedor;
        });

        return redirect()->route('proveedores.index')->with('exito', 'Proveedor "'.$proveedor->nombre.'" creado.');
    }

    public function edit(int $id): View
    {
        $proveedor = Proveedor::with('sucursales')->findOrFail($id);

        return view('proveedores.form', [
            'proveedor' => $proveedor,
            'sucursales' => Sucursal::where('activo', true)->orderBy('nombre')->get(),
            'asignadas' => $proveedor->sucursales->keyBy('id')->all(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $proveedor = Proveedor::findOrFail($id);
        $datos = $this->validar($request, $proveedor);

        DB::transaction(function () use ($proveedor, $datos, $request) {
            $proveedor->update($datos);
            $this->guardarSucursales($proveedor, $request);
        });

        return redirect()->route('proveedores.index')->with('exito', 'Proveedor actualizado.');
    }

    public function alternarActivo(int $id): RedirectResponse
    {
        $proveedor = Proveedor::findOrFail($id);
        $proveedor->forceFill(['activo' => ! $proveedor->activo])->save();

        return back()->with('exito', $proveedor->activo ? 'Proveedor activado.' : 'Proveedor desactivado: ya no aparece al registrar compras.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request, ?Proveedor $proveedor): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:150',
                Rule::unique('proveedores', 'nombre')->where('taller_id', $request->user()->taller_id)->whereNull('deleted_at')->ignore($proveedor?->id)],
            'ruc' => ['nullable', 'string', 'regex:/^\d{10}(\d{3})?$/'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ], [
            'nombre.unique' => 'Ya existe un proveedor con ese nombre.',
            'ruc.regex' => 'El RUC debe tener 10 o 13 dígitos.',
        ]);
    }

    /**
     * Sincroniza las sucursales donde trabaja el proveedor, con plazo, condiciones y marca de principal.
     */
    private function guardarSucursales(Proveedor $proveedor, Request $request): void
    {
        $filas = (array) $request->input('sucursales', []);
        $activas = Sucursal::query()->pluck('id')->all();
        $elegidas = [];

        foreach ($filas as $sucursalId => $fila) {
            if (empty($fila['activa']) || ! in_array((int) $sucursalId, $activas, true)) {
                continue;
            }

            $sucursal = Sucursal::findOrFail((int) $sucursalId);
            $plazo = ($fila['plazo_entrega_dias'] ?? '') === '' ? null : max(0, min(365, (int) $fila['plazo_entrega_dias']));
            $condiciones = trim((string) ($fila['condiciones_pago'] ?? '')) ?: null;

            $proveedor->asignarASucursal($sucursal, $condiciones, $plazo, ! empty($fila['es_principal']));
            $elegidas[] = $sucursal->id;
        }

        foreach ($proveedor->sucursales()->get() as $actual) {
            if (! in_array($actual->id, $elegidas, true) && in_array($actual->id, $activas, true)) {
                $proveedor->quitarDeSucursal($actual);
            }
        }
    }
}
