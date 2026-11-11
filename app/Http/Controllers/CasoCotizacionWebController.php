<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\ReglaAgente;
use App\Models\Servicio;
use App\Models\TipoEquipo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Casos de cotización: cada falla frecuente con sus síntomas, la causa probable y la forma de armar su precio
 * (repuesto con mano de obra incluida, servicio por costeo o tarifa fija). El administrador los edita aquí.
 * Un caso base se puede personalizar: se crea una copia del taller que reemplaza al original solo para este taller.
 */
class CasoCotizacionWebController extends Controller
{
    public function index(Request $request): View
    {
        $tallerId = (int) $request->user()->taller_id;

        return view('casos.index', [
            'casos' => ReglaAgente::visiblesParaTaller($tallerId)->orderByDesc('activo')->orderBy('prioridad')->orderBy('nombre')->get(),
            'servicios' => Servicio::pluck('nombre', 'codigo'),
            'productos' => Producto::pluck('nombre', 'id'),
            'tallerId' => $tallerId,
        ]);
    }

    public function create(): View
    {
        return view('casos.form', $this->datosFormulario(null));
    }

    public function store(Request $request): RedirectResponse
    {
        ReglaAgente::create($this->validar($request) + ['taller_id' => $request->user()->taller_id]);

        return redirect()->route('casos.index')->with('exito', 'Caso creado.');
    }

    public function edit(Request $request, int $id): View
    {
        return view('casos.form', $this->datosFormulario($this->buscar($request, $id)));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $caso = $this->buscar($request, $id);
        $datos = $this->validar($request);

        if ($caso->taller_id === null) {
            // Caso base: se guarda una copia propia que lo reemplaza para este taller.
            ReglaAgente::create($datos + ['taller_id' => $request->user()->taller_id, 'reemplaza_id' => $caso->id]);
        } else {
            $caso->update($datos);
        }

        return redirect()->route('casos.index')->with('exito', 'Caso guardado.');
    }

    public function alternarActivo(Request $request, int $id): RedirectResponse
    {
        $caso = $this->buscar($request, $id);

        if ($caso->taller_id === null) {
            $this->copiarParaTaller($caso, (int) $request->user()->taller_id, ['activo' => false]);
        } else {
            $caso->update(['activo' => ! $caso->activo]);
        }

        return back()->with('exito', 'Caso actualizado.');
    }

    /** Quitar un caso propio. Si era una copia de un caso base, el base vuelve a aparecer. */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $caso = $this->buscar($request, $id);

        if ($caso->taller_id === null) {
            return back()->withErrors(['accion' => 'Los casos base no se borran. Puede desactivarlos.']);
        }

        $caso->delete();

        return back()->with('exito', $caso->reemplaza_id ? 'Se restauró el caso base.' : 'Caso quitado.');
    }

    private function buscar(Request $request, int $id): ReglaAgente
    {
        return ReglaAgente::visiblesParaTaller((int) $request->user()->taller_id)->findOrFail($id);
    }

    /** @param  array<string, mixed>  $cambios */
    private function copiarParaTaller(ReglaAgente $base, int $tallerId, array $cambios): ReglaAgente
    {
        $copia = $base->replicate(['id', 'created_at', 'updated_at', 'deleted_at']);
        $copia->forceFill($cambios + ['taller_id' => $tallerId, 'reemplaza_id' => $base->id])->save();

        return $copia;
    }

    /** @return array<string, mixed> */
    private function datosFormulario(?ReglaAgente $caso): array
    {
        return [
            'caso' => $caso,
            'tipos' => TipoEquipo::orderBy('nombre')->get(['id', 'nombre']),
            'servicios' => Servicio::where('activo', true)->orderBy('nombre')->get(['codigo', 'nombre']),
            'productos' => Producto::where('activo', true)->orderBy('nombre')->get(['id', 'codigo', 'nombre']),
        ];
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        $tallerId = (int) $request->user()->taller_id;

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'sintomas' => ['required', 'string', 'max:2000'],
            'causa_probable' => ['required', 'string', 'max:1000'],
            'accion_sugerida' => ['required', 'string', 'max:1000'],
            'tipo_equipo_id' => ['nullable', 'integer', 'exists:tipos_equipo,id'],
            'modo_precio' => ['required', Rule::in(array_keys(ReglaAgente::MODOS))],
            'servicio_codigo' => ['nullable', 'string', Rule::exists('servicios', 'codigo')->where('taller_id', $tallerId), 'required_if:modo_precio,'.ReglaAgente::MODO_SERVICIO],
            'producto_sugerido_id' => ['nullable', 'integer', Rule::exists('productos', 'id')->where('taller_id', $tallerId), 'required_if:modo_precio,'.ReglaAgente::MODO_REPUESTO],
            'mano_obra_incluida' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'precio_fijo' => ['nullable', 'numeric', 'min:0', 'max:1000000', 'required_if:modo_precio,'.ReglaAgente::MODO_FIJO],
            'prioridad' => ['required', 'integer', 'min:1', 'max:10'],
        ], [
            'sintomas.required' => 'Escriba al menos un síntoma, uno por línea.',
            'servicio_codigo.required_if' => 'Elija el servicio que se cotiza.',
            'producto_sugerido_id.required_if' => 'Elija el repuesto que se cotiza.',
            'precio_fijo.required_if' => 'Escriba la tarifa fija.',
        ]);

        // Los síntomas se escriben uno por línea (o separados por comas) y se guardan como lista.
        $sintomas = collect(preg_split('/[\r\n,;]+/', $datos['sintomas']))
            ->map(fn ($s) => trim((string) $s))->filter()->unique()->values()->all();

        if ($sintomas === []) {
            abort(back()->withInput()->withErrors(['sintomas' => 'Escriba al menos un síntoma, uno por línea.']));
        }

        $datos['sintomas'] = $sintomas;
        $datos['activo'] = $request->boolean('activo', true);

        // Solo se guarda lo que el modo usa, para que el caso no arrastre datos que ya no aplican.
        if ($datos['modo_precio'] !== ReglaAgente::MODO_REPUESTO) {
            $datos['mano_obra_incluida'] = null;
            $datos['producto_sugerido_id'] = null;
        }

        if ($datos['modo_precio'] !== ReglaAgente::MODO_FIJO) {
            $datos['precio_fijo'] = null;
        }

        if ($datos['modo_precio'] === ReglaAgente::MODO_REPUESTO) {
            $datos['servicio_codigo'] = null;
        }

        return $datos;
    }
}
