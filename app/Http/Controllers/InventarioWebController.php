<?php

namespace App\Http\Controllers;

use App\Models\InventarioSucursal;
use App\Models\Sucursal;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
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
}
