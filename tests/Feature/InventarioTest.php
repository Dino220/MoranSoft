<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\InventarioSucursal;
use App\Models\MovimientoInventario;
use App\Models\OrdenDetalle;
use App\Models\OrdenDetalleLote;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\ProductoPrecio;
use App\Models\Proveedor;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\Inventario;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventarioTest extends TestCase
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

    private function ordenConRepuesto(Taller $taller, Usuario $usuario, Sucursal $sucursal, Producto $producto, float $cantidad): OrdenDetalle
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

        return OrdenDetalle::create([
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
    }

    public function test_entry_creates_a_lot_and_adds_stock(): void
    {
        [, $usuario, $sucursal, $producto] = $this->base();
        $proveedor = Proveedor::create(['taller_id' => $sucursal->taller_id, 'nombre' => 'Distribuidora Norte']);

        (new Inventario())->registrarEntrada($sucursal, $producto, 5, 8.50, $proveedor, 'FAC-001', $usuario);

        $registro = InventarioSucursal::query()->where('producto_id', $producto->id)->firstOrFail();
        $this->assertSame(5.0, (float) $registro->stock);
        $this->assertDatabaseHas('inventario_lotes', [
            'producto_id' => $producto->id,
            'proveedor_id' => $proveedor->id,
            'referencia_compra' => 'FAC-001',
            'cantidad_disponible' => 5,
        ]);
    }

    public function test_repair_uses_oldest_lot_first_and_keeps_traceability(): void
    {
        [$taller, $usuario, $sucursal, $producto] = $this->base();
        $inventario = new Inventario();

        $inventario->registrarEntrada($sucursal, $producto, 2, 5.00, null, 'FAC-A', $usuario);
        $inventario->registrarEntrada($sucursal, $producto, 3, 9.00, null, 'FAC-B', $usuario);

        $detalle = $this->ordenConRepuesto($taller, $usuario, $sucursal, $producto, 3);

        $costo = $inventario->despacharRepuesto($detalle, $usuario);

        // 2 unidades del lote A a 5 y 1 unidad del lote B a 9 = 19
        $this->assertSame(19.0, $costo);
        $this->assertSame(2, OrdenDetalleLote::query()->where('orden_detalle_id', $detalle->id)->count());
        $this->assertSame(2.0, (float) InventarioSucursal::query()->where('producto_id', $producto->id)->firstOrFail()->stock);
        $this->assertSame(2, MovimientoInventario::query()->where('tipo', 'salida')->count());
    }

    public function test_repair_without_enough_stock_is_rejected_and_nothing_changes(): void
    {
        [$taller, $usuario, $sucursal, $producto] = $this->base();
        (new Inventario())->registrarEntrada($sucursal, $producto, 1, 5.00, null, null, $usuario);

        $detalle = $this->ordenConRepuesto($taller, $usuario, $sucursal, $producto, 4);

        $this->expectException(DomainException::class);
        (new Inventario())->despacharRepuesto($detalle, $usuario);
    }

    public function test_stock_traffic_light_follows_the_rules(): void
    {
        [, , $sucursal, $producto] = $this->base();

        $registro = InventarioSucursal::create([
            'taller_id' => $sucursal->taller_id, 'sucursal_id' => $sucursal->id, 'producto_id' => $producto->id,
            'stock' => 0, 'stock_minimo' => 2,
        ]);
        $this->assertSame('rojo', $registro->semaforo());

        $registro->update(['stock' => 2]);
        $this->assertSame('amarillo', $registro->fresh()->semaforo());

        $registro->update(['stock' => 5]);
        $this->assertSame('verde', $registro->fresh()->semaforo());
    }

    public function test_price_changes_are_kept_in_history(): void
    {
        [, $usuario, , $producto] = $this->base();

        $this->actingAs($usuario);
        $producto->update(['precio_venta' => 30]);

        $this->assertSame(2, ProductoPrecio::query()->where('producto_id', $producto->id)->count());
        $this->assertDatabaseHas('auditorias', [
            'tabla' => 'productos',
            'registro_id' => $producto->id,
            'campo' => 'precio_venta',
            'valor_nuevo' => '30.00',
            'usuario_id' => $usuario->id,
        ]);
    }
}
