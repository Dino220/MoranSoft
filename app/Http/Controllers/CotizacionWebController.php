<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltraPorSucursal;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\CotizacionDetalle;
use App\Models\Equipo;
use App\Models\InsumoBase;
use App\Models\Marca;
use App\Models\ModeloEquipo;
use App\Models\Producto;
use App\Models\ReglaAgente;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\TipoEquipo;
use App\Services\ParametrosTaller;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CotizacionWebController extends Controller
{
    use FiltraPorSucursal;

    public function index(Request $request): View
    {
        $estado = $request->query('estado');

        $sucursalId = $this->sucursalElegida($request);

        $cotizaciones = Cotizacion::with(['cliente', 'sucursal'])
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

        $marcas = Marca::query()->where('activo', true)->orderBy('nombre')->get(['id', 'nombre']);

        $modelosPorMarca = ModeloEquipo::query()->where('activo', true)->orderBy('nombre')->get(['marca_id', 'nombre'])
            ->groupBy('marca_id')
            ->map(fn ($grupo) => $grupo->pluck('nombre')->unique()->values());

        return view('cotizaciones.create', [
            'sucursales' => $sucursales,
            'validezPorDefecto' => now()->addDays($dias)->toDateString(),
            'marcas' => $marcas,
            'modelosPorMarca' => $modelosPorMarca,
            'fallas' => $this->fallasFrecuentes($sucursales),
        ]);
    }

    /**
     * Fallas frecuentes con el precio estimado de su servicio en cada sucursal (sin IVA).
     *
     * @param  iterable<Sucursal>  $sucursales
     * @return array<int, array<string, mixed>>
     */
    private function fallasFrecuentes(iterable $sucursales): array
    {
        $servicios = Servicio::query()->where('activo', true)->get()->keyBy('codigo');

        return ReglaAgente::query()->where('activo', true)->orderBy('prioridad')->orderBy('nombre')->get()
            ->map(function (ReglaAgente $regla) use ($servicios, $sucursales) {
                $servicio = $regla->servicio_codigo ? $servicios->get($regla->servicio_codigo) : null;
                $precios = [];
                $sinCosto = false;

                if ($servicio !== null) {
                    foreach ($sucursales as $sucursal) {
                        $costeo = $servicio->costear($sucursal);
                        $precios[$sucursal->id] = (float) $costeo['precio_sugerido'];
                        $sinCosto = $sinCosto || ! empty($costeo['insumos_sin_costo']);
                    }
                }

                return [
                    'id' => $regla->id,
                    'nombre' => $regla->nombre,
                    'causa' => $regla->causa_probable,
                    'accion' => $regla->accion_sugerida,
                    'servicio' => $servicio?->nombre,
                    'precios' => $precios,
                    'sin_costo' => $sinCosto,
                ];
            })->values()->all();
    }

    /**
     * Buscador de clientes para el autocompletado: nombre, apellido, cédula o celular.
     */
    public function buscarClientes(Request $request): JsonResponse
    {
        $texto = trim((string) $request->query('q', ''));

        if (mb_strlen($texto) < 2) {
            return response()->json([]);
        }

        $consulta = Cliente::query()->where('activo', true);

        foreach (preg_split('/\s+/', $texto) as $palabra) {
            $consulta->where(function ($q) use ($palabra) {
                $q->where('nombres', 'like', "%{$palabra}%")
                    ->orWhere('apellidos', 'like', "%{$palabra}%")
                    ->orWhere('identificacion', 'like', "%{$palabra}%")
                    ->orWhere('celular', 'like', "%{$palabra}%");
            });
        }

        $clientes = $consulta->orderBy('nombres')->limit(8)->get();

        $equipos = Equipo::with('modelo.marca')->whereIn('cliente_id', $clientes->pluck('id'))->get()->groupBy('cliente_id');

        return response()->json($clientes->map(fn (Cliente $c) => [
            'id' => $c->id,
            'nombre' => trim($c->nombres.' '.$c->apellidos),
            'identificacion' => $c->identificacion,
            'celular' => $c->celular,
            'equipos' => ($equipos->get($c->id) ?? collect())->map(fn (Equipo $e) => [
                'id' => $e->id,
                'texto' => trim(($e->modelo->marca->nombre ?? '').' '.($e->modelo->nombre ?? '')).($e->pulgadas ? ' '.$e->pulgadas.'"' : '').($e->serie ? ' · serie '.$e->serie : ''),
            ])->values(),
        ])->values());
    }

    public function guardar(Request $request): RedirectResponse
    {
        $tallerId = $request->user()->taller_id;

        $datos = $request->validate([
            'equipo_id' => ['nullable', 'integer'],
            'cliente_id' => ['nullable', 'integer'],
            'cliente_nuevo.nombres' => ['nullable', 'string', 'max:100'],
            'cliente_nuevo.apellidos' => ['nullable', 'string', 'max:100'],
            'cliente_nuevo.identificacion' => ['nullable', 'string', 'max:20'],
            'cliente_nuevo.celular' => ['nullable', 'string', 'max:20'],
            'equipo_nuevo.marca_id' => ['nullable', 'integer'],
            'equipo_nuevo.marca_otra' => ['nullable', 'string', 'max:60'],
            'equipo_nuevo.modelo' => ['nullable', 'string', 'max:80'],
            'equipo_nuevo.pulgadas' => ['nullable', 'integer', 'min:10', 'max:120'],
            'equipo_nuevo.serie' => ['nullable', 'string', 'max:80'],
            'regla_id' => ['nullable', 'integer'],
            'falla' => ['nullable', 'string', 'max:500'],
            'sucursal_id' => ['required', 'integer'],
            'validez_hasta' => ['nullable', 'date', 'after_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        $sucursal = Sucursal::find($datos['sucursal_id']);

        if ($sucursal === null) {
            return back()->withInput()->withErrors(['accion' => 'Elija una sucursal de la lista.']);
        }

        $equipo = ! empty($datos['equipo_id']) ? Equipo::find($datos['equipo_id']) : null;

        if (! empty($datos['equipo_id']) && $equipo === null) {
            return back()->withInput()->withErrors(['accion' => 'El equipo elegido no existe.']);
        }

        // Cliente: el del equipo, uno existente o uno nuevo.
        $cliente = $equipo?->cliente;

        if ($cliente === null && ! empty($datos['cliente_id'])) {
            $cliente = Cliente::find($datos['cliente_id']);
        }

        $nuevo = $datos['cliente_nuevo'] ?? [];

        if ($cliente === null) {
            if (blank($nuevo['nombres'] ?? null) || blank($nuevo['identificacion'] ?? null)) {
                return back()->withInput()->withErrors(['accion' => 'Busque y elija un cliente, o escriba los nombres y la cédula del cliente nuevo.']);
            }

            if (Cliente::where('identificacion', trim($nuevo['identificacion']))->exists()) {
                return back()->withInput()->withErrors(['accion' => 'Ya existe un cliente con esa cédula. Búsquelo por su cédula.']);
            }
        }

        $nuevoEquipo = $datos['equipo_nuevo'] ?? [];
        $tieneEquipoNuevo = $equipo === null && (filled($nuevoEquipo['marca_id'] ?? null) || filled($nuevoEquipo['marca_otra'] ?? null) || filled($nuevoEquipo['modelo'] ?? null));

        if ($equipo === null && ! $tieneEquipoNuevo) {
            return back()->withInput()->withErrors(['accion' => 'Elija el equipo del cliente o indique la marca y el modelo del televisor.']);
        }

        $regla = ! empty($datos['regla_id']) ? ReglaAgente::find($datos['regla_id']) : null;

        $cotizacion = DB::transaction(function () use ($datos, $tallerId, $sucursal, $cliente, $nuevo, $equipo, $tieneEquipoNuevo, $nuevoEquipo, $regla) {
            $cliente ??= Cliente::create([
                'taller_id' => $tallerId,
                'tipo_identificacion' => 'cedula',
                'identificacion' => trim($nuevo['identificacion']),
                'nombres' => trim($nuevo['nombres']),
                'apellidos' => trim($nuevo['apellidos'] ?? '') ?: '-',
                'celular' => $nuevo['celular'] ?? null,
                'activo' => true,
            ]);

            if ($equipo === null && $tieneEquipoNuevo) {
                $equipo = Equipo::create([
                    'taller_id' => $tallerId,
                    'cliente_id' => $cliente->id,
                    'modelo_equipo_id' => $this->resolverModelo($tallerId, $nuevoEquipo)->id,
                    'serie' => $nuevoEquipo['serie'] ?? null,
                    'pulgadas' => $nuevoEquipo['pulgadas'] ?? null,
                ]);
            }

            $observaciones = collect([
                filled($datos['falla'] ?? null) ? 'Falla reportada: '.trim($datos['falla']) : null,
                $datos['observaciones'] ?? null,
            ])->filter()->implode("\n");

            $cotizacion = Cotizacion::create([
                'taller_id' => $tallerId,
                'sucursal_id' => $sucursal->id,
                'cliente_id' => $cliente->id,
                'equipo_id' => $equipo->id,
                'validez_hasta' => $datos['validez_hasta'] ?? null,
                'observaciones' => $observaciones !== '' ? $observaciones : null,
            ]);

            // La falla frecuente trae un servicio sugerido: se agrega ya con su precio estimado.
            $servicio = $regla?->servicio_codigo ? Servicio::where('codigo', $regla->servicio_codigo)->first() : null;

            if ($servicio !== null) {
                CotizacionDetalle::create([
                    'taller_id' => $tallerId,
                    'cotizacion_id' => $cotizacion->id,
                    'servicio_id' => $servicio->id,
                    'tipo' => 'mano_obra',
                    'descripcion' => $servicio->nombre,
                    'cantidad' => 1,
                    'precio_unitario' => $servicio->costear($sucursal)['precio_sugerido'],
                    'descuento' => 0,
                    'iva_porcentaje' => app(ParametrosTaller::class)->obtener(Taller::findOrFail($tallerId), 'iva_porcentaje'),
                ]);
            }

            return $cotizacion;
        });

        return redirect()->route('cotizaciones.show', $cotizacion->id)
            ->with('exito', 'Cotización creada. Revise las líneas y ajuste lo que haga falta.');
    }

    /**
     * Marca y modelo del catálogo; si el modelo no existe se crea para el taller.
     *
     * @param  array<string, mixed>  $datos
     */
    private function resolverModelo(int $tallerId, array $datos): ModeloEquipo
    {
        $marca = ! empty($datos['marca_id']) ? Marca::find($datos['marca_id']) : null;

        if ($marca === null) {
            $nombre = trim((string) ($datos['marca_otra'] ?? '')) ?: 'Otra marca';
            $marca = Marca::query()->where('nombre', $nombre)->first()
                ?? Marca::create(['taller_id' => $tallerId, 'nombre' => $nombre, 'activo' => true]);
        }

        $nombreModelo = trim((string) ($datos['modelo'] ?? '')) ?: 'Modelo no indicado';

        $modelo = ModeloEquipo::query()->where('marca_id', $marca->id)->where('nombre', $nombreModelo)->first();

        if ($modelo !== null) {
            return $modelo;
        }

        $tipo = TipoEquipo::query()->where('nombre', 'Televisor')->first() ?? TipoEquipo::query()->first();

        return ModeloEquipo::create([
            'taller_id' => $tallerId,
            'marca_id' => $marca->id,
            'tipo_equipo_id' => $tipo->id,
            'nombre' => $nombreModelo,
            'activo' => true,
        ]);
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
        $cotizacion = Cotizacion::with(['cliente', 'detalles', 'sucursal'])->findOrFail($id);

        return view('cotizaciones.show', [
            'cotizacion' => $cotizacion,
            'servicios' => Servicio::orderBy('nombre')->get(),
            'itemsBuscables' => $this->itemsBuscables(),
            'costoServicios' => $this->costoDeServicios($cotizacion),
            'insumosBase' => InsumoBase::with('producto')->get(),
        ]);
    }

    /**
     * Costo real de los servicios de la cotización (repuestos, insumos base y mano de obra), sin margen.
     */
    private function costoDeServicios(Cotizacion $cotizacion): float
    {
        $sucursal = Sucursal::findOrFail($cotizacion->sucursal_id);
        $costo = 0.0;

        foreach ($cotizacion->detalles->whereNotNull('servicio_id') as $linea) {
            $servicio = Servicio::find($linea->servicio_id);

            if ($servicio !== null) {
                $costo += $servicio->costear($sucursal)['costo_total'] * (float) $linea->cantidad;
            }
        }

        return round($costo, 2);
    }

    /**
     * Servicios y repuestos para el buscador de líneas.
     *
     * @return array<int, array<string, mixed>>
     */
    private function itemsBuscables(): array
    {
        $servicios = Servicio::where('activo', true)->orderBy('nombre')->get()->map(fn (Servicio $s) => [
            'clave' => 's'.$s->id,
            'servicio_id' => $s->id,
            'tipo' => 'mano_obra',
            'nombre' => $s->nombre,
            'etiqueta' => 'Servicio',
            'precio' => null,
        ]);

        $productos = Producto::where('activo', true)->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'precio_venta'])->map(fn (Producto $p) => [
            'clave' => 'p'.$p->id,
            'servicio_id' => null,
            'tipo' => 'repuesto',
            'nombre' => $p->nombre,
            'etiqueta' => 'Repuesto · '.$p->codigo,
            'precio' => (float) $p->precio_venta > 0 ? (float) $p->precio_venta : null,
        ]);

        return $servicios->concat($productos)->values()->all();
    }

    /**
     * Versión para entregar al cliente: sin costos, sin margen y sin el ajuste de ganancia.
     * El ajuste se reparte dentro de los precios de las líneas, de modo que los números cuadran.
     */
    public function paraCliente(int $id): View
    {
        $cotizacion = Cotizacion::with(['cliente', 'detalles', 'sucursal', 'equipo.modelo.marca'])->findOrFail($id);

        $base = (float) $cotizacion->detalles->sum('subtotal');
        $factor = $base > 0 ? ((float) $cotizacion->subtotal) / $base : 1.0;

        $lineas = $cotizacion->detalles->map(fn ($d) => [
            'descripcion' => $d->descripcion,
            'cantidad' => (float) $d->cantidad,
            'subtotal' => round((float) $d->subtotal * $factor, 2),
        ])->values()->all();

        // La diferencia de redondeo se absorbe en la última línea para que la suma sea exacta.
        if ($lineas !== []) {
            $diferencia = round((float) $cotizacion->subtotal - array_sum(array_column($lineas, 'subtotal')), 2);
            $lineas[count($lineas) - 1]['subtotal'] = round($lineas[count($lineas) - 1]['subtotal'] + $diferencia, 2);
        }

        foreach ($lineas as &$linea) {
            $linea['unitario'] = $linea['cantidad'] > 0 ? round($linea['subtotal'] / $linea['cantidad'], 2) : 0.0;
        }
        unset($linea);

        return view('cotizaciones.cliente', [
            'cotizacion' => $cotizacion,
            'taller' => Taller::findOrFail($cotizacion->taller_id),
            'lineas' => $lineas,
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
