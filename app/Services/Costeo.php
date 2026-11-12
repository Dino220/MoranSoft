<?php

namespace App\Services;

use App\Models\CosteoHistorial;
use App\Models\GastoFijo;
use App\Models\InsumoBase;
use App\Models\InventarioLote;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Servicio;
use App\Models\ServicioInsumo;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Illuminate\Support\Collection;

/**
 * Costeo de servicios. Costo = insumos de la receta + insumos base, más merma, más mano de obra,
 * más la parte de los gastos fijos que le toca (opcional); el precio sugerido añade el margen del servicio.
 *
 * El costo de cada insumo sale de las compras de la sucursal según el método elegido por el taller:
 * 1 = último costo de compra, 2 = promedio ponderado de lo que hay en stock, 3 = el mayor de las últimas 3 compras
 * (prudente cuando los precios suben). Los repuestos recuperados de equipos abandonados nunca fijan un costo.
 */
class Costeo
{
    public const METODO_ULTIMO = 1;

    public const METODO_PROMEDIO = 2;

    public const METODO_MAXIMO_RECIENTE = 3;

    public const METODOS = [
        self::METODO_ULTIMO => 'Último costo de compra',
        self::METODO_PROMEDIO => 'Promedio ponderado del stock',
        self::METODO_MAXIMO_RECIENTE => 'Mayor de las últimas 3 compras',
    ];

    public function __construct(private readonly Inventario $inventario) {}

    public function metodo(Taller $taller): int
    {
        $metodo = (int) (new ParametrosTaller)->obtener($taller, 'metodo_costo');

        return array_key_exists($metodo, self::METODOS) ? $metodo : self::METODO_ULTIMO;
    }

    /**
     * Costo unitario de un producto en una sucursal según el método del taller; null si nunca se ha comprado.
     */
    public function costoUnitario(Sucursal $sucursal, Producto $producto, ?int $metodo = null): ?float
    {
        $metodo ??= $this->metodo(Taller::withoutGlobalScopes()->findOrFail($sucursal->taller_id));

        if ($metodo === self::METODO_ULTIMO) {
            return $this->inventario->ultimoCosto($sucursal, $producto);
        }

        $compras = InventarioLote::withoutGlobalScopes()
            ->where('sucursal_id', $sucursal->id)
            ->where('producto_id', $producto->id)
            ->where(fn ($q) => $q->whereNull('referencia_compra')->orWhere('referencia_compra', '!=', 'ABANDONO'));

        if ($metodo === self::METODO_PROMEDIO) {
            $con = (clone $compras)->where('cantidad_disponible', '>', 0)->get(['costo_unitario', 'cantidad_disponible']);
            $unidades = (float) $con->sum('cantidad_disponible');

            if ($unidades > 0) {
                return round($con->sum(fn ($l) => (float) $l->costo_unitario * (float) $l->cantidad_disponible) / $unidades, 4);
            }
        }

        if ($metodo === self::METODO_MAXIMO_RECIENTE) {
            $ultimos = (clone $compras)->orderByDesc('fecha_ingreso')->orderByDesc('id')->limit(3)->pluck('costo_unitario');

            if ($ultimos->isNotEmpty()) {
                return (float) $ultimos->max();
            }
        }

        return $this->inventario->ultimoCosto($sucursal, $producto);
    }

    /**
     * @return array{costo_insumos: float, costo_insumos_base: float, merma: float, costo_mano_obra: float, costo_indirecto: float, indirecto_por_hora: float, costo_total: float, margen_porcentaje: float, precio_sugerido: float, utilidad: float, margen_sobre_precio: float, metodo: int, insumos_sin_costo: array<int, string>}
     */
    public function costear(Servicio $servicio, Sucursal $sucursal): array
    {
        $taller = Taller::withoutGlobalScopes()->findOrFail($sucursal->taller_id);
        $parametros = new ParametrosTaller;
        $metodo = $this->metodo($taller);
        $sinCosto = [];

        $suma = function (iterable $insumos) use ($sucursal, $metodo, &$sinCosto): float {
            $total = 0.0;

            foreach ($insumos as $insumo) {
                $costo = $this->costoUnitario($sucursal, $insumo->producto, $metodo);

                if ($costo === null) {
                    $sinCosto[] = $insumo->producto->nombre;

                    continue;
                }

                $total += (float) $insumo->cantidad * $costo;
            }

            return $total;
        };

        $receta = $servicio->insumos()
            ->with(['producto' => fn ($q) => $q->withoutGlobalScopes()->withTrashed()])
            ->get();
        $base = InsumoBase::query()
            ->with(['producto' => fn ($q) => $q->withoutGlobalScopes()->withTrashed()])
            ->get();

        $costoBase = $suma($base);
        $costoInsumos = $suma($receta) + $costoBase;
        $merma = $costoInsumos * (float) $parametros->obtener($taller, 'merma_porcentaje') / 100;
        $manoObra = round((float) $servicio->horas_estandar * (float) $servicio->tarifa_hora, 2);
        $porHora = $this->indirectoPorHora($taller);
        $indirecto = round((float) $servicio->horas_estandar * $porHora, 2);

        $costoTotal = round($costoInsumos + $merma + $manoObra + $indirecto, 2);
        $margen = (float) $servicio->margen_porcentaje;
        $precio = round($costoTotal * (1 + $margen / 100), 2);

        return [
            'costo_insumos' => round($costoInsumos, 2),
            'costo_insumos_base' => round($costoBase, 2),
            'merma' => round($merma, 2),
            'costo_mano_obra' => $manoObra,
            'costo_indirecto' => $indirecto,
            'indirecto_por_hora' => round($porHora, 4),
            'costo_total' => $costoTotal,
            'margen_porcentaje' => $margen,
            'precio_sugerido' => $precio,
            'utilidad' => round($precio - $costoTotal, 2),
            'margen_sobre_precio' => $precio > 0 ? round(($precio - $costoTotal) / $precio * 100, 2) : 0.0,
            'metodo' => $metodo,
            'insumos_sin_costo' => array_values(array_unique($sinCosto)),
        ];
    }

    /**
     * Gastos fijos mensuales activos repartidos entre las horas productivas del mes; cero si el taller no los incluye.
     */
    public function indirectoPorHora(Taller $taller): float
    {
        $parametros = new ParametrosTaller;

        if ((int) $parametros->obtener($taller, 'gastos_fijos_en_costo') !== 1) {
            return 0.0;
        }

        $horas = (float) $parametros->obtener($taller, 'horas_productivas_mes');

        if ($horas <= 0) {
            return 0.0;
        }

        $gastos = (float) GastoFijo::withoutGlobalScopes()->where('taller_id', $taller->id)->where('activo', true)->sum('monto_mensual');

        return $gastos / $horas;
    }

    /**
     * Insumos cuya última compra cambió de precio más que el umbral del taller respecto a la compra anterior.
     *
     * @return Collection<int, array{producto: string, anterior: float, actual: float, variacion: float, proveedor: ?string, servicios: int}>
     */
    public function variaciones(Sucursal $sucursal): Collection
    {
        $taller = Taller::withoutGlobalScopes()->findOrFail($sucursal->taller_id);
        $umbral = (float) (new ParametrosTaller)->obtener($taller, 'alerta_variacion_costo_porcentaje');

        $lotes = InventarioLote::withoutGlobalScopes()
            ->where('sucursal_id', $sucursal->id)
            ->where(fn ($q) => $q->whereNull('referencia_compra')->orWhereNotIn('referencia_compra', ['ABANDONO', 'AJUSTE']))
            ->orderBy('fecha_ingreso')->orderBy('id')
            ->get(['producto_id', 'proveedor_id', 'costo_unitario'])
            ->groupBy('producto_id');

        $productos = Producto::withoutGlobalScopes()->withTrashed()->whereIn('id', $lotes->keys())->pluck('nombre', 'id');
        $proveedores = Proveedor::withoutGlobalScopes()->withTrashed()->pluck('nombre', 'id');
        $usos = ServicioInsumo::withoutGlobalScopes()->selectRaw('producto_id, count(distinct servicio_id) as total')->groupBy('producto_id')->pluck('total', 'producto_id');

        return $lotes
            ->map(function (Collection $filas, $productoId) use ($umbral, $productos, $proveedores, $usos) {
                if ($filas->count() < 2) {
                    return null;
                }

                $actual = $filas->last();
                $anterior = (float) $filas->get($filas->count() - 2)->costo_unitario;

                if ($anterior <= 0) {
                    return null;
                }

                $variacion = round(((float) $actual->costo_unitario - $anterior) / $anterior * 100, 2);

                return abs($variacion) >= $umbral ? [
                    'producto' => $productos[$productoId] ?? '—',
                    'anterior' => $anterior,
                    'actual' => (float) $actual->costo_unitario,
                    'variacion' => $variacion,
                    'proveedor' => $actual->proveedor_id ? ($proveedores[$actual->proveedor_id] ?? null) : null,
                    'servicios' => (int) ($usos[$productoId] ?? 0),
                ] : null;
            })
            ->filter()
            ->sortByDesc(fn (array $v) => abs($v['variacion']))
            ->values();
    }

    /**
     * Guarda una foto del costeo actual del servicio.
     */
    public function fotografiar(Servicio $servicio, Sucursal $sucursal, ?Usuario $usuario, string $motivo): CosteoHistorial
    {
        $c = $this->costear($servicio, $sucursal);

        return CosteoHistorial::create([
            'taller_id' => $servicio->taller_id,
            'servicio_id' => $servicio->id,
            'sucursal_id' => $sucursal->id,
            'usuario_id' => $usuario?->id,
            'motivo' => mb_substr($motivo, 0, 100),
            'metodo_costo' => $c['metodo'],
            'costo_insumos' => $c['costo_insumos'],
            'merma' => $c['merma'],
            'costo_mano_obra' => $c['costo_mano_obra'],
            'costo_indirecto' => $c['costo_indirecto'],
            'costo_total' => $c['costo_total'],
            'margen_porcentaje' => $c['margen_porcentaje'],
            'precio_sugerido' => $c['precio_sugerido'],
        ]);
    }
}
