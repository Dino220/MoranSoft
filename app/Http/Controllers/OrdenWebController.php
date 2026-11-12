<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltraPorSucursal;
use App\Models\AmpliacionOrden;
use App\Models\InsumoBase;
use App\Models\OrdenNota;
use App\Models\OrdenServicio;
use App\Models\Servicio;
use App\Models\SesionTrabajo;
use App\Models\SolicitudInsumo;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\ParametrosTaller;
use App\Services\UsoInsumosBase;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrdenWebController extends Controller
{
    use FiltraPorSucursal;

    public function index(Request $request): View
    {
        $usuario = $request->user();
        $estado = $request->query('estado');
        $buscar = trim((string) $request->query('q'));
        $mias = $request->boolean('mias') || $this->soloVeLasSuyas($usuario);

        $sucursalId = $this->sucursalElegida($request);

        $ordenes = OrdenServicio::with(['cliente', 'sucursal', 'equipo.modelo.marca'])
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->when($estado && isset(OrdenServicio::ESTADOS_TEXTO[$estado]), fn ($q) => $q->where('estado', $estado))
            ->when($buscar !== '', fn ($q) => $q->where('numero', 'like', "%{$buscar}%"))
            ->when($mias, fn ($q) => $q->where('tecnico_id', $usuario->id))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('ordenes.index', [
            'ordenes' => $ordenes,
            'estado' => $estado,
            'buscar' => $buscar,
            'mias' => $mias,
            'obligadoAMias' => $this->soloVeLasSuyas($usuario),
            'sucursales' => $this->sucursalesParaFiltro(),
            'sucursalId' => $sucursalId,
        ]);
    }

    public function show(Request $request, int $id): View
    {
        $usuario = $request->user();
        $orden = OrdenServicio::with(['cliente', 'equipo.modelo.marca', 'detalles', 'historial.usuario', 'notas.usuario', 'sesiones.tecnico'])
            ->findOrFail($id);

        abort_if($this->soloVeLasSuyas($usuario) && (int) $orden->tecnico_id !== (int) $usuario->id, 403);

        $sesionAbierta = SesionTrabajo::abiertaDe($usuario);

        return view('ordenes.show', [
            'orden' => $orden,
            'siguientes' => OrdenServicio::TRANSICIONES[$orden->estado] ?? [],
            'tecnico' => $orden->tecnico_id ? Usuario::find($orden->tecnico_id) : null,
            'tecnicos' => $usuario->tienePermiso('ordenes.asignar')
                ? Usuario::where('activo', true)->whereHas('rol', fn ($q) => $q->where('nombre', 'TECNICO'))->orderBy('nombres')->get()
                : collect(),
            'insumosBase' => InsumoBase::with('producto')->get(),
            'usoBaseRegistrado' => app(UsoInsumosBase::class)->yaRegistrado($orden),
            'precioCerrado' => (new ParametrosTaller)->precioCerrado(Taller::findOrFail($orden->taller_id)),
            'ampliaciones' => AmpliacionOrden::with('solicitante')->where('orden_servicio_id', $orden->id)->latest('id')->get(),
            'serviciosCatalogo' => Servicio::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
            'solicitudesInsumo' => SolicitudInsumo::with(['producto', 'solicitante'])->where('orden_servicio_id', $orden->id)->latest('id')->get(),
            'sesionAbierta' => $sesionAbierta,
            'sesionEnEstaOrden' => $sesionAbierta && (int) $sesionAbierta->orden_servicio_id === $orden->id,
            'puedeTrabajar' => in_array($orden->estado, [OrdenServicio::ESTADO_EN_DIAGNOSTICO, OrdenServicio::ESTADO_EN_REPARACION], true),
            'minutosTrabajados' => (int) $orden->sesiones->sum('minutos'),
            'manoDeObra' => round((float) $orden->sesiones->sum('costo_mano_obra'), 2),
            'tiposNota' => [
                OrdenNota::TIPO_TECNICA => 'Nota técnica',
                OrdenNota::TIPO_DIAGNOSTICO => 'Diagnóstico',
                OrdenNota::TIPO_CLIENTE => 'Mensaje para el cliente',
            ],
        ]);
    }

    public function cambiarEstado(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'estado' => ['required', 'string'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ]);

        $orden = OrdenServicio::findOrFail($id);

        try {
            $orden->cambiarEstado($datos['estado'], $request->user(), $datos['comentario'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['estado' => $e->getMessage()]);
        }

        return back()->with('exito', 'Estado actualizado a «'.OrdenServicio::ESTADOS_TEXTO[$datos['estado']].'».');
    }

    public function agregarNota(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', Rule::in(OrdenNota::TIPOS)],
            'texto' => ['required', 'string', 'max:2000'],
        ]);

        return $this->ejecutar(fn () => OrdenServicio::findOrFail($id)->agregarNota($request->user(), $datos['texto'], $datos['tipo']), 'Nota guardada.');
    }

    public function iniciarSesion(Request $request, int $id): RedirectResponse
    {
        return $this->ejecutar(fn () => SesionTrabajo::iniciar(OrdenServicio::findOrFail($id), $request->user()), 'Empezó el tiempo de trabajo.');
    }

    public function finalizarSesion(Request $request): RedirectResponse
    {
        $sesion = SesionTrabajo::abiertaDe($request->user());

        if ($sesion === null) {
            return back()->withErrors(['sesion' => 'No tiene un trabajo en curso.']);
        }

        return $this->ejecutar(fn () => $sesion->finalizar(), 'Se registró el tiempo trabajado.');
    }

    public function asignar(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['tecnico_id' => ['required', 'integer']]);

        $tecnico = Usuario::find($datos['tecnico_id']);

        if ($tecnico === null) {
            return back()->withErrors(['tecnico_id' => 'Elija un técnico de la lista.']);
        }

        return $this->ejecutar(fn () => OrdenServicio::findOrFail($id)->asignarTecnico($tecnico, $request->user()), 'Técnico asignado.');
    }

    /** Quien solo trabaja en el taller ve únicamente las órdenes que tiene asignadas. */
    private function soloVeLasSuyas(Usuario $usuario): bool
    {
        return ! $usuario->tienePermiso('ordenes.asignar') && ! $usuario->tienePermiso('ordenes.crear');
    }

    private function ejecutar(callable $accion, string $mensaje): RedirectResponse
    {
        try {
            $accion();
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back()->with('exito', $mensaje);
    }
}
