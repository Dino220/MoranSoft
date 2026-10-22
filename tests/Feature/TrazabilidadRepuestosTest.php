<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\Equipo;
use App\Models\OrdenDetalle;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\Inventario;
use App\Services\TrazabilidadRepuestos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrazabilidadRepuestosTest extends TestCase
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

    private function comprar(Taller $taller, Usuario $usuario, Sucursal $sucursal, Proveedor $proveedor, Producto $producto, float $cantidad, float $costo): Compra
    {
        $compra = Compra::create([
            'taller_id' => $taller->id,
            'sucursal_id' => $sucursal->id,
            'proveedor_id' => $proveedor->id,
            'usuario_id' => $usuario->id,
            'fecha_compra' => now()->toDateString(),
        ]);

        CompraDetalle::create([
            'taller_id' => $taller->id,
            'compra_id' => $compra->id,
            'producto_id' => $producto->id,
            'cantidad' => $cantidad,
            'precio_unitario' => $costo,
            'iva_porcentaje' => 0,
        ]);

        $compra->recibir($usuario);

        return $compra->fresh();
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

    public function test_muestra_proveedor_compra_y_costo_de_cada_lote_usado(): void
    {
        [$taller, $usuario, $sucursal, $producto] = $this->base();
        $proveedorA = Proveedor::create(['taller_id' => $taller->id, 'nombre' => 'Distribuidora A']);
        $proveedorB = Proveedor::create(['taller_id' => $taller->id, 'nombre' => 'Distribuidora B']);

        $compraA = $this->comprar($taller, $usuario, $sucursal, $proveedorA, $producto, 2, 5);
        $compraB = $this->comprar($taller, $usuario, $sucursal, $proveedorB, $producto, 3, 9);

        [$orden, $detalle] = $this->ordenConRepuesto($taller, $usuario, $sucursal, $producto, 3);
        (new Inventario)->despacharRepuesto($detalle, $usuario);

        $filas = (new TrazabilidadRepuestos)->deOrden($orden);

        $this->assertCount(2, $filas);
        $this->assertSame(['Distribuidora A', 'Distribuidora B'], $filas->pluck('proveedor')->all());
        $this->assertSame([$compraA->numero, $compraB->numero], $filas->pluck('compra_numero')->all());
        $this->assertSame([2.0, 1.0], $filas->pluck('cantidad')->all());
        $this->assertSame([5.0, 9.0], $filas->pluck('costo_unitario')->all());
        $this->assertSame([10.0, 9.0], $filas->pluck('costo_total')->all());
        $this->assertSame(19.0, (new TrazabilidadRepuestos)->costoTotal($orden));
    }

    public function test_una_orden_sin_repuestos_no_tiene_trazabilidad(): void
    {
        [$taller, $usuario, $sucursal, $producto] = $this->base();
        [$orden] = $this->ordenConRepuesto($taller, $usuario, $sucursal, $producto, 1);

        $this->assertCount(0, (new TrazabilidadRepuestos)->deOrden($orden));
        $this->assertSame(0.0, (new TrazabilidadRepuestos)->costoTotal($orden));
    }

    public function test_resumen_por_proveedor_suma_unidades_y_costo(): void
    {
        [$taller, $usuario, $sucursal, $producto] = $this->base();
        $proveedorA = Proveedor::create(['taller_id' => $taller->id, 'nombre' => 'Distribuidora A']);
        $proveedorB = Proveedor::create(['taller_id' => $taller->id, 'nombre' => 'Distribuidora B']);

        $this->comprar($taller, $usuario, $sucursal, $proveedorA, $producto, 2, 5);
        $this->comprar($taller, $usuario, $sucursal, $proveedorB, $producto, 3, 9);

        [, $detalle] = $this->ordenConRepuesto($taller, $usuario, $sucursal, $producto, 3);
        (new Inventario)->despacharRepuesto($detalle, $usuario);

        $resumen = (new TrazabilidadRepuestos)->resumenPorProveedor($taller->id);

        $this->assertSame(['Distribuidora A', 'Distribuidora B'], $resumen->pluck('proveedor')->all());
        $this->assertSame([2.0, 1.0], $resumen->pluck('unidades')->all());
        $this->assertSame([10.0, 9.0], $resumen->pluck('costo_total')->all());
    }
}
