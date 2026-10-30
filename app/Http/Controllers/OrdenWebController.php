<?php

namespace App\Http\Controllers;

use App\Models\OrdenServicio;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrdenWebController extends Controller
{
    public function index(Request $request): View
    {
        $estado = $request->query('estado');
        $buscar = trim((string) $request->query('q'));

        $ordenes = OrdenServicio::with(['cliente', 'equipo.modelo.marca'])
            ->when($estado && isset(OrdenServicio::ESTADOS_TEXTO[$estado]), fn ($q) => $q->where('estado', $estado))
            ->when($buscar !== '', fn ($q) => $q->where('numero', 'like', "%{$buscar}%"))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('ordenes.index', compact('ordenes', 'estado', 'buscar'));
    }

    public function show(int $id): View
    {
        $orden = OrdenServicio::with(['cliente', 'equipo.modelo.marca', 'detalles', 'historial.usuario', 'notas'])
            ->findOrFail($id);

        return view('ordenes.show', [
            'orden' => $orden,
            'siguientes' => OrdenServicio::TRANSICIONES[$orden->estado] ?? [],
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
}
