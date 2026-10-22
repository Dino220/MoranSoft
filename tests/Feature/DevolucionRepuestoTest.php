<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\InventarioLote;
use App\Models\InventarioSucursal;
use App\Models\MovimientoInventario;
use App\Models\OrdenDetalle;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\Inventario;
use App\Services\TrazabilidadRepuestos;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevolucionRepuestoTest extends TestCase
{
    use RefreshDatabase;

    private function base(): array
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $producto = Producto::create([
            'taller_id' => $taller->id,
            'codigo' => 'FTE-32',
            'nombre' => 'Fuente de poder 32 pulgadas',
            'precio_venta' => 25,
            'iva_porcentaje' => 15,
        ]);

        return [$taller, $usuario, $sucursal, $producto];
    }

    private function ordenConRepuesto(Taller $taller, Usuario $usuario, Sucursal $sucursal, Producto $producto, float $cantidad): array
    {
        $cliente = Cliente::factory()->create(['taller_id' => $taller->id]);
        $equipo = Equipo::factory()->create(['taller_id' => $taller->id, 'cliente_id' => $cliente->id]);
        $orden = OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'sucursal_id' => $sucursal->id,
            'cliente_id' => $cliente->id,
            'equipo_id' => $equipo->id,
            'recibido_por_usuario_id' => $usuario->id,
        ]);

        $detalle = OrdenDetalle::create([
            'taller_id' => $taller->id,
            'orden_servicio_id' => $orden->id,
            'tipo' => 'repuesto',
            'producto_id' => $producto->id,
            'descripcion' => 'Fuente de poder',
            'cantidad' => $cantidad,
            'precio_unitario' => 25,
            'descuento' => 0,
            'iva_porcentaje' => 0,
        ]);

        return [$orden, $detalle];
    }

    private function stock(Sucursal $sucursal, Producto $producto): float
    {
        return (float) InventarioSucursal::withoutGlobalScopes()
            ->where('sucursal_id', $sucursal->id)
            ->where('producto_id', $producto->id)
            ->value('stock');
    }

    public function test_la_devolucion_repone_los_lotes_mas_recientes_y_ajusta_la_trazabilidad(): void
    {
        [$taller, $usuario, $sucursal, $producto] = $this->base();
        $inventario = new Inventario;
        $inventario->registrarEntrada($sucursal, $producto, 2, 5.00, null, 'FAC-A', $usuario);
        $inventario->registrarEntrada($sucursal, $producto, 3, 9.00, null, 'FAC-B', $usuario);

        [$orden, $detalle] = $this->ordenConRepuesto($taller, $usuario, $sucursal, $producto, 3);
        $inventario->despacharRepuesto($detalle, $usuario);

        $inventario->devolverRepuesto($detalle, 2, $usuario, 'El cliente ya tenía la pieza');

        // Se devuelve 1 al lote B (a 9) y 1 al lote A (a 5).
        $this->assertSame(4.0, $this->stock($sucursal, $producto));
        $this->assertSame(
            [1.0, 3.0],
            InventarioLote::withoutGlobalScopes()->orderBy('id')->get()->map(fn ($l) => (float) $l->cantidad_disponible)->all()
        );
        $this->assertSame(2, MovimientoInventario::withoutGlobalScopes()->where('tipo', 'devolucion')->count());

        // Quedó usada 1 unidad del lote A a 5.
        $this->assertSame(5.0, (new TrazabilidadRepuestos)->costoTotal($orden));
    }

    public function test_no_se_devuelve_mas_de_lo_despachado(): void
    {
        [$taller, $usuario, $sucursal, $producto] = $this->base();
        $inventario = new Inventario;
        $inventario->registrarEntrada($sucursal, $producto, 5, 5.00, null, null, $usuario);

        [, $detalle] = $this->ordenConRepuesto($taller, $usuario, $sucursal, $producto, 1);
        $inventario->despacharRepuesto($detalle, $usuario);

        try {
            $inventario->devolverRepuesto($detalle, 2, $usuario);
            $this->fail('Se esperaba una DomainException.');
        } catch (DomainException) {
            $this->assertSame(4.0, $this->stock($sucursal, $producto));
        }
    }

    public function test_las_devoluciones_se_acumulan_contra_lo_despachado(): void
    {
        [$taller, $usuario, $sucursal, $producto] = $this->base();
        $inventario = new Inventario;
        $inventario->registrarEntrada($sucursal, $producto, 5, 5.00, null, null, $usuario);

        [, $detalle] = $this->ordenConRepuesto($taller, $usuario, $sucursal, $producto, 2);
        $inventario->despacharRepuesto($detalle, $usuario);

        $inventario->devolverRepuesto($detalle, 1, $usuario);
        $inventario->devolverRepuesto($detalle, 1, $usuario);
        $this->assertSame(5.0, $this->stock($sucursal, $producto));

        $this->expectException(DomainException::class);
        $inventario->devolverRepuesto($detalle, 1, $usuario);
    }

    public function test_cantidad_invalida_y_linea_sin_repuesto_se_rechazan(): void
    {
        [$taller, $usuario, $sucursal, $producto] = $this->base();
        [, $detalle] = $this->ordenConRepuesto($taller, $usuario, $sucursal, $producto, 1);

        try {
            (new Inventario)->devolverRepuesto($detalle, 0, $usuario);
            $this->fail('Se esperaba error por cantidad cero.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $detalle->forceFill(['producto_id' => null])->saveQuietly();

        $this->expectException(DomainException::class);
        (new Inventario)->devolverRepuesto($detalle->fresh(), 1, $usuario);
    }
}
