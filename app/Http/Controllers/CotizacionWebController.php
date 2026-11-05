<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltraPorSucursal;
use App\Models\Cotizacion;
use App\Models\CotizacionDetalle;
use App\Models\Equipo;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Services\ParametrosTaller;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CotizacionWebController extends Controller
{
    use FiltraPorSucursal;

    public function index(Request $request): View
    {
        $estado = $request->query('estado');

        $sucursalId = $this->sucursalElegida($request);

        $cotizaciones = Cotizacion::with('cliente')
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('cotizaciones.index', [
            'cotizaciones' => $cotizaciones,
            'estado' => $estado,
            'sucursales' => $this->sucursalesParaFiltro(),
            'sucursalId' => $sucursalId,
        ]);
    }

    public function crear(Request $request, ParametrosTaller $parametros): View
    {
        $usuario = $request->user();
        $sucursales = $usuario->sucursales->isNotEmpty() ? $usuario->sucursales : Sucursal::orderBy('nombre')->get();
        $dias = (int) $parametros->obtener(Taller::findOrFail($usuario->taller_id), 'cotizacion_validez_dias');

        return view('cotizaciones.create', [
            'equipos' => Equipo::with(['cliente', 'modelo.marca'])->get()->sortBy(fn ($e) => $e->cliente->nombres ?? '')->groupBy('cliente_id'),
            'sucursales' => $sucursales,
            'validezPorDefecto' => now()->addDays($dias)->toDateString(),
        ]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'equipo_id' => ['required', 'integer'],
            'sucursal_id' => ['required', 'integer'],
            'validez_hasta' => ['nullable', 'date', 'after_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        $equipo = Equipo::find($datos['equipo_id']);
        $sucursal = Sucursal::find($datos['sucursal_id']);

        if ($equipo === null || $sucursal === null) {
            return back()->withInput()->withErrors(['accion' => 'Elija un equipo y una sucursal de la lista.']);
        }

        $cotizacion = Cotizacion::create([
            'taller_id' => $request->user()->taller_id,
            'sucursal_id' => $sucursal->id,
            'cliente_id' => $equipo->cliente_id,
            'equipo_id' => $equipo->id,
            'validez_hasta' => $datos['validez_hasta'] ?? null,
            'observaciones' => $datos['observaciones'] ?? null,
        ]);

        return redirect()->route('cotizaciones.show', $cotizacion->id)->with('exito', 'Cotización creada. Agregue las líneas.');
    }

    public function agregarLinea(Request $request, int $id, ParametrosTaller $parametros): RedirectResponse
    {
        $datos = $request->validate([
            'servicio_id' => ['nullable', 'integer'],
            'tipo' => ['required', Rule::in(['mano_obra', 'repuesto', 'otro'])],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'precio_unitario' => ['nullable', 'numeric', 'min:0'],
        ]);

        $cotizacion = Cotizacion::findOrFail($id);

        if ($cotizacion->estado !== Cotizacion::BORRADOR) {
            return back()->withErrors(['accion' => 'Solo se puede modificar una cotización en borrador.']);
        }

        $servicio = ! empty($datos['servicio_id']) ? Servicio::find($datos['servicio_id']) : null;
        $descripcion = $datos['descripcion'] ?? null;
        $precio = $datos['precio_unitario'] ?? null;
        $tipo = $datos['tipo'];

        if ($servicio !== null) {
            $descripcion = $servicio->nombre;
            $tipo = 'mano_obra';
            $precio ??= $servicio->costear(Sucursal::findOrFail($cotizacion->sucursal_id))['precio_sugerido'];
        }

        if (blank($descripcion) || $precio === null) {
            return back()->withInput()->withErrors(['accion' => 'Indique la descripción y el precio, o elija un servicio.']);
        }

        CotizacionDetalle::create([
            'taller_id' => $cotizacion->taller_id,
            'cotizacion_id' => $cotizacion->id,
            'servicio_id' => $servicio?->id,
            'tipo' => $tipo,
            'descripcion' => $descripcion,
            'cantidad' => $datos['cantidad'],
            'precio_unitario' => $precio,
            'descuento' => 0,
            'iva_porcentaje' => $parametros->obtener(Taller::findOrFail($cotizacion->taller_id), 'iva_porcentaje'),
        ]);

        return back()->with('exito', 'Línea agregada.');
    }

    public function quitarLinea(int $id, int $lineaId): RedirectResponse
    {
        $cotizacion = Cotizacion::findOrFail($id);

        if ($cotizacion->estado !== Cotizacion::BORRADOR) {
            return back()->withErrors(['accion' => 'Solo se puede modificar una cotización en borrador.']);
        }

        CotizacionDetalle::where('cotizacion_id', $cotizacion->id)->findOrFail($lineaId)->delete();
        $cotizacion->recalcularTotales();

        return back()->with('exito', 'Línea quitada.');
    }

    public function show(int $id): View
    {
        $cotizacion = Cotizacion::with(['cliente', 'detalles'])->findOrFail($id);

        return view('cotizaciones.show', [
            'cotizacion' => $cotizacion,
            'servicios' => Servicio::orderBy('nombre')->get(),
        ]);
    }

    public function ajustar(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'ajuste_tipo' => ['required', Rule::in(Cotizacion::AJUSTES)],
            'ajuste_valor' => ['required', 'numeric', 'min:0'],
        ]);

        return $this->ejecutar($id, fn (Cotizacion $c) => $c->ajustarGanancia($datos['ajuste_tipo'], (float) $datos['ajuste_valor']), 'Ganancia ajustada.');
    }

    public function quitarAjuste(int $id): RedirectResponse
    {
        return $this->ejecutar($id, fn (Cotizacion $c) => $c->quitarAjusteGanancia(), 'Se quitó el ajuste de ganancia.');
    }

    public function emitir(int $id): RedirectResponse
    {
        return $this->ejecutar($id, fn (Cotizacion $c) => $c->emitir(), 'Cotización enviada al cliente.');
    }

    public function autorizar(Request $request, int $id): RedirectResponse
    {
        return $this->ejecutar($id, fn (Cotizacion $c) => $c->autorizarPrecioBajo($request->user()), 'Precio autorizado.');
    }

    public function aprobar(int $id): RedirectResponse
    {
        return $this->ejecutar($id, fn (Cotizacion $c) => $c->aprobar(), 'Cotización aprobada.');
    }

    public function rechazar(int $id): RedirectResponse
    {
        return $this->ejecutar($id, fn (Cotizacion $c) => $c->rechazar(), 'Cotización rechazada.');
    }

    public function convertir(Request $request, int $id): RedirectResponse
    {
        try {
            $orden = Cotizacion::findOrFail($id)->convertirEnOrden($request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return redirect()->route('ordenes.show', $orden->id)->with('exito', 'Se creó la orden '.$orden->numero.'.');
    }

    private function ejecutar(int $id, callable $accion, string $mensaje): RedirectResponse
    {
        try {
            $accion(Cotizacion::findOrFail($id));
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back()->with('exito', $mensaje);
    }
}
