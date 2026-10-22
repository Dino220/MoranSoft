<?php

namespace App\Services;

use App\Models\OrdenServicio;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Responde de dónde salió cada repuesto usado: qué lote, de qué proveedor, en qué compra y a qué costo.
 */
class TrazabilidadRepuestos
{
    /**
     * Un registro por cada lote usado en la orden, en el orden en que se consumieron.
     *
     * @return Collection<int, array{orden_detalle_id: int, descripcion: string, producto_codigo: ?string, producto: ?string, lote_id: int, fecha_ingreso: string, referencia_compra: ?string, proveedor_id: ?int, proveedor: ?string, compra_numero: ?string, cantidad: float, costo_unitario: float, costo_total: float}>
     */
    public function deOrden(OrdenServicio $orden): Collection
    {
        return DB::table('orden_detalle_lotes as odl')
            ->join('orden_detalles as od', 'od.id', '=', 'odl.orden_detalle_id')
            ->join('inventario_lotes as l', 'l.id', '=', 'odl.lote_id')
            ->leftJoin('productos as p', 'p.id', '=', 'l.producto_id')
            ->leftJoin('proveedores as pr', 'pr.id', '=', 'l.proveedor_id')
            ->leftJoin('compra_detalles as cd', 'cd.id', '=', 'l.compra_detalle_id')
            ->leftJoin('compras as c', 'c.id', '=', 'cd.compra_id')
            ->where('odl.taller_id', $orden->taller_id)
            ->where('od.orden_servicio_id', $orden->id)
            ->orderBy('odl.id')
            ->get([
                'od.id as orden_detalle_id',
                'od.descripcion',
                'p.codigo as producto_codigo',
                'p.nombre as producto',
                'l.id as lote_id',
                'l.fecha_ingreso',
                'l.referencia_compra',
                'pr.id as proveedor_id',
                'pr.nombre as proveedor',
                'c.numero as compra_numero',
                'odl.cantidad',
                'odl.costo_unitario',
            ])
            ->map(fn (object $fila) => [
                'orden_detalle_id' => (int) $fila->orden_detalle_id,
                'descripcion' => (string) $fila->descripcion,
                'producto_codigo' => $fila->producto_codigo,
                'producto' => $fila->producto,
                'lote_id' => (int) $fila->lote_id,
                'fecha_ingreso' => (string) $fila->fecha_ingreso,
                'referencia_compra' => $fila->referencia_compra,
                'proveedor_id' => $fila->proveedor_id === null ? null : (int) $fila->proveedor_id,
                'proveedor' => $fila->proveedor,
                'compra_numero' => $fila->compra_numero,
                'cantidad' => (float) $fila->cantidad,
                'costo_unitario' => (float) $fila->costo_unitario,
                'costo_total' => round((float) $fila->cantidad * (float) $fila->costo_unitario, 2),
            ]);
    }

    /**
     * Costo total de los repuestos usados en una orden, según el costo real de cada lote.
     */
    public function costoTotal(OrdenServicio $orden): float
    {
        return round((float) $this->deOrden($orden)->sum('costo_total'), 2);
    }

    /**
     * Cuántas unidades y qué costo suma cada proveedor en los repuestos usados en reparaciones.
     * Los repuestos sin proveedor (ajustes, por ejemplo) se agrupan como "Sin proveedor".
     *
     * @return Collection<int, array{proveedor_id: ?int, proveedor: string, unidades: float, costo_total: float}>
     */
    public function resumenPorProveedor(int $tallerId, ?CarbonInterface $desde = null, ?CarbonInterface $hasta = null): Collection
    {
        $consulta = DB::table('orden_detalle_lotes as odl')
            ->join('inventario_lotes as l', 'l.id', '=', 'odl.lote_id')
            ->leftJoin('proveedores as pr', 'pr.id', '=', 'l.proveedor_id')
            ->where('odl.taller_id', $tallerId);

        if ($desde !== null) {
            $consulta->where('odl.created_at', '>=', $desde);
        }

        if ($hasta !== null) {
            $consulta->where('odl.created_at', '<=', $hasta);
        }

        return $consulta
            ->groupBy('pr.id', 'pr.nombre')
            ->orderBy('pr.nombre')
            ->get([
                'pr.id as proveedor_id',
                'pr.nombre as proveedor',
                DB::raw('SUM(odl.cantidad) as unidades'),
                DB::raw('SUM(odl.cantidad * odl.costo_unitario) as costo_total'),
            ])
            ->map(fn (object $fila) => [
                'proveedor_id' => $fila->proveedor_id === null ? null : (int) $fila->proveedor_id,
                'proveedor' => $fila->proveedor ?? 'Sin proveedor',
                'unidades' => (float) $fila->unidades,
                'costo_total' => round((float) $fila->costo_total, 2),
            ]);
    }
}
