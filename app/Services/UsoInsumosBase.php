<?php

namespace App\Services;

use App\Models\InsumoBase;
use App\Models\OrdenDetalle;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\SolicitudInsumo;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Registra el consumo real de los insumos base (estaño, flux…) en una orden: descuenta del inventario
 * por FIFO y deja su costo, de modo que cuenten en el costo real del trabajo.
 * Las cantidades son las que definió el propietario, o las que aprobó para esa orden.
 */
class UsoInsumosBase
{
    public const PREFIJO = 'Insumo base: ';

    /**
     * Cantidad vigente de cada insumo base en la orden: base o la última cambiada y aprobada.
     *
     * @return Collection<int, array{producto_id: int, producto: Producto, cantidad: float}>
     */
    public function plan(OrdenServicio $orden): Collection
    {
        $aprobadas = SolicitudInsumo::query()
            ->where('orden_servicio_id', $orden->id)->where('estado', SolicitudInsumo::APROBADA)
            ->orderBy('id')->get()->keyBy('producto_id');

        return InsumoBase::with('producto')->get()
            ->filter(fn (InsumoBase $i) => $i->producto !== null)
            ->map(fn (InsumoBase $i) => [
                'producto_id' => $i->producto_id,
                'producto' => $i->producto,
                'cantidad' => (float) ($aprobadas->get($i->producto_id)?->cantidad_solicitada ?? $i->cantidad),
            ])->values();
    }

    public function yaRegistrado(OrdenServicio $orden): bool
    {
        return OrdenDetalle::query()->where('orden_servicio_id', $orden->id)
            ->where('descripcion', 'like', self::PREFIJO.'%')->exists();
    }

    /**
     * @return int Cantidad de insumos registrados.
     *
     * @throws DomainException
     */
    public function registrar(OrdenServicio $orden, Usuario $usuario): int
    {
        if (in_array($orden->estado, [OrdenServicio::ESTADO_ENTREGADO, OrdenServicio::ESTADO_CANCELADO], true)) {
            throw new DomainException('La orden ya está cerrada.');
        }

        if ($this->yaRegistrado($orden)) {
            throw new DomainException('Los insumos base de esta orden ya fueron registrados.');
        }

        $plan = $this->plan($orden)->filter(fn (array $p) => $p['cantidad'] > 0);

        if ($plan->isEmpty()) {
            throw new DomainException('No hay insumos base definidos para registrar.');
        }

        $inventario = app(Inventario::class);

        DB::transaction(function () use ($plan, $orden, $usuario, $inventario) {
            foreach ($plan as $p) {
                $detalle = OrdenDetalle::create([
                    'taller_id' => $orden->taller_id,
                    'orden_servicio_id' => $orden->id,
                    'tipo' => 'otro',
                    'producto_id' => $p['producto_id'],
                    'descripcion' => self::PREFIJO.$p['producto']->nombre,
                    'cantidad' => $p['cantidad'],
                    'precio_unitario' => 0,
                    'descuento' => 0,
                    'iva_porcentaje' => 0,
                ]);

                $inventario->despacharRepuesto($detalle, $usuario);
            }
        });

        return $plan->count();
    }
}
