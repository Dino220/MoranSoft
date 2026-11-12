<?php

namespace App\Http\Controllers;

use App\Models\AbandonoEquipo;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Services\CotizacionPdf;
use App\Services\EquiposNoRetirados;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AbandonoWebController extends Controller
{
    public function index(Request $request, EquiposNoRetirados $servicio, CotizacionPdf $pdf): View
    {
        $sucursalId = $request->integer('sucursal') ?: null;
        $taller = Taller::findOrFail($request->user()->taller_id);

        $pendientes = $servicio->pendientes($taller, $sucursalId)->map(function (array $f) use ($pdf, $taller) {
            $cliente = $f['orden']->cliente;
            $numero = $pdf->telefonoWhatsapp($cliente?->celular ?? $cliente?->telefono);
            $mensaje = "Hola {$cliente?->nombres}, le escribimos de {$taller->nombre}. Su equipo (orden {$f['orden']->numero}) "
                .($f['estado'] === OrdenServicio::ESTADO_LISTO ? 'está listo para retirar' : 'espera su respuesta sobre la reparación')
                ." desde hace {$f['dias']} días. El plazo de retiro es de {$f['limite']} días y después se cobra bodegaje. Por favor comuníquese con nosotros.";
            $f['whatsapp'] = $numero ? 'https://wa.me/'.$numero.'?text='.rawurlencode($mensaje) : null;

            return $f;
        });

        $abandonos = AbandonoEquipo::query()
            ->with(['orden.cliente', 'orden.equipo.modelo.marca', 'repuestos.producto'])
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->orderByRaw("case estado when 'EN_BODEGA' then 0 when 'DESARMADO' then 1 else 2 end")
            ->orderByDesc('fecha_declaracion')
            ->get();

        return view('abandonos.index', [
            'pendientes' => $pendientes,
            'abandonos' => $abandonos,
            'productos' => Producto::where('activo', true)->orderBy('nombre')->get(['id', 'codigo', 'nombre']),
            'sucursales' => Sucursal::query()->orderBy('nombre')->get(['id', 'nombre']),
            'sucursalId' => $sucursalId,
        ]);
    }

    public function declarar(Request $request, int $ordenId, EquiposNoRetirados $servicio): RedirectResponse
    {
        $datos = $request->validate(['notas' => ['nullable', 'string', 'max:500']]);

        try {
            $servicio->declarar(OrdenServicio::findOrFail($ordenId), $request->user(), $datos['notas'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back()->with('exito', 'Equipo declarado abandonado. Ahora puede desarmarlo o darlo de baja.');
    }

    public function desarmar(Request $request, int $id, EquiposNoRetirados $servicio): RedirectResponse
    {
        $datos = $request->validate([
            'repuestos' => ['required', 'array', 'min:1'],
            'repuestos.*.producto_id' => ['nullable', 'integer'],
            'repuestos.*.cantidad' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $filas = collect($datos['repuestos'])->filter(fn ($r) => ! empty($r['producto_id']) && (float) ($r['cantidad'] ?? 0) > 0)->values()->all();

        try {
            $servicio->desarmar(AbandonoEquipo::findOrFail($id), $filas, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back()->with('exito', 'Repuestos ingresados al inventario por abandono.');
    }

    public function chatarra(Request $request, int $id, EquiposNoRetirados $servicio): RedirectResponse
    {
        $datos = $request->validate(['valor_chatarra' => ['nullable', 'numeric', 'min:0', 'max:1000000']]);

        try {
            $servicio->darDeBaja(AbandonoEquipo::findOrFail($id), $request->user(), isset($datos['valor_chatarra']) ? (float) $datos['valor_chatarra'] : null);
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back()->with('exito', 'Equipo dado de baja como chatarra.');
    }
}
