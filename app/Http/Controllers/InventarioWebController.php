<?php

namespace App\Http\Controllers;

use App\Models\InventarioSucursal;
use App\Models\Sucursal;
use App\Services\Inventario;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InventarioWebController extends Controller
{
    public function index(Request $request): View
    {
        $semaforo = in_array($request->query('semaforo'), ['rojo', 'amarillo', 'verde'], true) ? $request->query('semaforo') : null;
        $sucursalId = $request->integer('sucursal') ?: null;
        $busqueda = trim((string) $request->query('q', ''));

        $base = InventarioSucursal::query()
            ->whereHas('producto')
            ->when($sucursalId, fn (Builder $q) => $q->where('sucursal_id', $sucursalId))
            ->when($busqueda !== '', fn (Builder $q) => $q->whereHas('producto', fn (Builder $p) => $p
                ->where('nombre', 'like', '%'.$busqueda.'%')
                ->orWhere('codigo', 'like', '%'.$busqueda.'%')));

        $rojo = (clone $base)->where('stock', '<=', 0)->count();
        $amarillo = (clone $base)->where('stock', '>', 0)->whereColumn('stock', '<=', 'stock_minimo')->count();
        $verde = (clone $base)->where('stock', '>', 0)->whereColumn('stock', '>', 'stock_minimo')->count();

        $items = (clone $base)
            ->when($semaforo === 'rojo', fn (Builder $q) => $q->where('stock', '<=', 0))
            ->when($semaforo === 'amarillo', fn (Builder $q) => $q->where('stock', '>', 0)->whereColumn('stock', '<=', 'stock_minimo'))
            ->when($semaforo === 'verde', fn (Builder $q) => $q->where('stock', '>', 0)->whereColumn('stock', '>', 'stock_minimo'))
            ->with('producto')
            ->orderBy('stock')
            ->paginate(25)
            ->withQueryString();

        $sucursales = Sucursal::query()->orderBy('nombre')->get(['id', 'nombre']);

        return view('inventario.index', [
            'items' => $items,
            'sucursales' => $sucursales,
            'sucursalNombres' => $sucursales->pluck('nombre', 'id'),
            'conteo' => ['rojo' => $rojo, 'amarillo' => $amarillo, 'verde' => $verde],
            'semaforo' => $semaforo,
            'sucursalId' => $sucursalId,
            'busqueda' => $busqueda,
        ]);
    }

    public function ajustar(Request $request, int $id, Inventario $inventario): RedirectResponse
    {
        $datos = $request->validate([
            'cantidad_real' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'motivo' => ['required', 'string', 'max:255'],
            'costo_unitario' => ['nullable', 'numeric', 'min:0'],
        ], ['motivo.required' => 'Escriba el motivo del ajuste (por ejemplo: conteo físico).']);

        $registro = InventarioSucursal::with('producto')->findOrFail($id);
        $sucursal = Sucursal::findOrFail($registro->sucursal_id);

        try {
            $diferencia = $inventario->ajustar(
                $sucursal,
                $registro->producto,
                (float) $datos['cantidad_real'],
                $request->user(),
                $datos['motivo'],
                isset($datos['costo_unitario']) ? (float) $datos['costo_unitario'] : null,
            );
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back()->with('exito', $diferencia === 0.0
            ? 'El stock ya coincidía con lo contado.'
            : 'Stock ajustado ('.($diferencia > 0 ? '+' : '').rtrim(rtrim(number_format($diferencia, 2), '0'), '.').').');
    }

    public function minimo(Request $request, int $id): RedirectResponse
    {
        $datos = $request->validate(['stock_minimo' => ['required', 'numeric', 'min:0', 'max:1000000']]);

        InventarioSucursal::findOrFail($id)->update(['stock_minimo' => $datos['stock_minimo']]);

        return back()->with('exito', 'Stock mínimo actualizado.');
    }
}
