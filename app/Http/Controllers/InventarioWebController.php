<?php

namespace App\Http\Controllers;

use App\Models\InventarioSucursal;
use App\Models\MovimientoInventario;
use App\Models\Producto;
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

    /**
     * Etiqueta clara del tipo de movimiento para el dueño.
     *
     * @return array{0: string, 1: string} [texto, clase]
     */
    public static function etiquetaMovimiento(MovimientoInventario $m): array
    {
        return match (true) {
            $m->referencia_tipo === 'abandono' => ['Abandono', 'border-alerta/50 bg-alerta/10 text-[#8a5a00]'],
            $m->referencia_tipo === 'transferencia' && $m->tipo === 'salida' => ['Traslado (sale)', 'border-acento/40 bg-cielo/10 text-acento-oscuro'],
            $m->referencia_tipo === 'transferencia' => ['Traslado (entra)', 'border-acento/40 bg-cielo/10 text-acento-oscuro'],
            $m->tipo === 'entrada' => ['Compra', 'border-exito/40 bg-exito/10 text-exito'],
            $m->tipo === 'salida' => ['Consumo en orden', 'border-plomo-400 bg-plomo-100 text-plomo-700'],
            $m->tipo === 'devolucion' => ['Devolución', 'border-plomo-400 bg-plomo-100 text-plomo-700'],
            default => ['Ajuste', 'border-peligro/40 bg-peligro/10 text-peligro'],
        };
    }

    public function movimientos(Request $request): View
    {
        $filtro = $request->query('tipo');
        $sucursalId = $request->integer('sucursal') ?: null;

        $movimientos = MovimientoInventario::query()
            ->with(['producto', 'usuario'])
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->when($filtro === 'abandono', fn ($q) => $q->where('referencia_tipo', 'abandono'))
            ->when($filtro === 'traslado', fn ($q) => $q->where('referencia_tipo', 'transferencia'))
            ->when($filtro === 'compra', fn ($q) => $q->where('tipo', 'entrada')->where('referencia_tipo', 'compra'))
            ->when($filtro === 'consumo', fn ($q) => $q->where('tipo', 'salida')->where('referencia_tipo', 'orden_detalle'))
            ->when($filtro === 'ajuste', fn ($q) => $q->where('referencia_tipo', 'ajuste'))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $sucursales = Sucursal::query()->orderBy('nombre')->get(['id', 'nombre']);

        return view('inventario.movimientos', [
            'movimientos' => $movimientos,
            'filtro' => $filtro,
            'sucursales' => $sucursales,
            'sucursalNombres' => $sucursales->pluck('nombre', 'id'),
            'sucursalId' => $sucursalId,
            'productos' => Producto::where('activo', true)->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'unidad']),
        ]);
    }

    /**
     * Repuestos recuperados de un equipo que el cliente nunca retiró.
     */
    public function abandono(Request $request, Inventario $inventario): RedirectResponse
    {
        $datos = $request->validate([
            'sucursal_id' => ['required', 'integer'],
            'producto_id' => ['required', 'integer'],
            'cantidad' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'motivo' => ['required', 'string', 'max:255'],
        ], ['motivo.required' => 'Indique de qué equipo abandonado salen los repuestos.']);

        $sucursal = Sucursal::find($datos['sucursal_id']);
        $producto = Producto::find($datos['producto_id']);

        if ($sucursal === null || $producto === null) {
            return back()->withInput()->withErrors(['accion' => 'Elija la sucursal y el producto de la lista.']);
        }

        try {
            $inventario->registrarAbandono($sucursal, $producto, (float) $datos['cantidad'], $request->user(), $datos['motivo']);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['accion' => $e->getMessage()]);
        }

        return back()->with('exito', 'Ingresó '.rtrim(rtrim(number_format((float) $datos['cantidad'], 2), '0'), '.').' × '.$producto->nombre.' por abandono, a costo simbólico de $0.01.');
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
