<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\InventarioLote;
use App\Models\InventarioSucursal;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprasTest extends TestCase
{
    use RefreshDatabase;

    private function base(): array
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $proveedor = Proveedor::create([
            'taller_id' => $taller->id,
            'nombre' => 'Distribuidor Norte',
            'activo' => true,
        ]);
        $producto = Producto::create([
            'taller_id' => $taller->id,
            'codigo' => 'FTE-32',
            'nombre' => 'Fuente de poder 32 pulgadas',
            'precio_venta' => 25,
            'iva_porcentaje' => 15,
        ]);

        return [$taller, $usuario, $sucursal, $proveedor, $producto];
    }

    private function compra(Taller $taller, Usuario $usuario, Sucursal $sucursal, Proveedor $proveedor): Compra
    {
        return Compra::create([
            'taller_id' => $taller->id,
            'sucursal_id' => $sucursal->id,
            'proveedor_id' => $proveedor->id,
            'usuario_id' => $usuario->id,
            'fecha_compra' => now()->toDateString(),
        ]);
    }

    public function test_totales_se_calculan_desde_las_lineas(): void
    {
        [$taller, $usuario, $sucursal, $proveedor, $producto] = $this->base();
        $compra = $this->compra($taller, $usuario, $sucursal, $proveedor);

        CompraDetalle::create([
            'taller_id' => $taller->id,
            'compra_id' => $compra->id,
            'producto_id' => $producto->id,
            'cantidad' => 2,
            'precio_unitario' => 10,
            'iva_porcentaje' => 15,
        ]);

        $compra->refresh();

        $this->assertSame('CMP-', substr($compra->numero, 0, 4));
        $this->assertSame(Compra::BORRADOR, $compra->estado);
        $this->assertEquals(20.0, (float) $compra->subtotal);
        $this->assertEquals(3.0, (float) $compra->iva);
        $this->assertEquals(23.0, (float) $compra->total);
    }

    public function test_recibir_crea_lotes_con_costo_proveedor_y_enlace_a_la_linea(): void
    {
        [$taller, $usuario, $sucursal, $proveedor, $producto] = $this->base();
        $compra = $this->compra($taller, $usuario, $sucursal, $proveedor);

        $linea = CompraDetalle::create([
            'taller_id' => $taller->id,
            'compra_id' => $compra->id,
            'producto_id' => $producto->id,
            'cantidad' => 5,
            'precio_unitario' => 12.5,
            'iva_porcentaje' => 15,
        ]);

        $compra->recibir($usuario);

        $this->assertSame(Compra::RECIBIDA, $compra->fresh()->estado);
        $this->assertNotNull($compra->fresh()->recibida_at);

        $stock = InventarioSucursal::withoutGlobalScopes()
            ->where('sucursal_id', $sucursal->id)
            ->where('producto_id', $producto->id)
            ->firstOrFail();
        $this->assertEquals(5.0, (float) $stock->stock);

        $lote = InventarioLote::withoutGlobalScopes()->where('compra_detalle_id', $linea->id)->firstOrFail();
        $this->assertEquals(12.5, (float) $lote->costo_unitario);
        $this->assertEquals($proveedor->id, $lote->proveedor_id);
        $this->assertEquals(5.0, (float) $lote->cantidad_disponible);
    }

    public function test_no_se_modifican_lineas_de_una_compra_recibida(): void
    {
        [$taller, $usuario, $sucursal, $proveedor, $producto] = $this->base();
        $compra = $this->compra($taller, $usuario, $sucursal, $proveedor);

        CompraDetalle::create([
            'taller_id' => $taller->id,
            'compra_id' => $compra->id,
            'producto_id' => $producto->id,
            'cantidad' => 1,
            'precio_unitario' => 10,
            'iva_porcentaje' => 15,
        ]);

        $compra->recibir($usuario);

        $this->expectException(DomainException::class);

        CompraDetalle::create([
            'taller_id' => $taller->id,
            'compra_id' => $compra->id,
            'producto_id' => $producto->id,
            'cantidad' => 1,
            'precio_unitario' => 10,
            'iva_porcentaje' => 15,
        ]);
    }

    public function test_no_se_recibe_dos_veces_ni_una_compra_vacia(): void
    {
        [$taller, $usuario, $sucursal, $proveedor, $producto] = $this->base();
        $vacia = $this->compra($taller, $usuario, $sucursal, $proveedor);

        try {
            $vacia->recibir($usuario);
            $this->fail('Se esperaba error por compra sin líneas.');
        } catch (DomainException) {
            $this->assertSame(Compra::BORRADOR, $vacia->fresh()->estado);
        }

        $compra = $this->compra($taller, $usuario, $sucursal, $proveedor);
        CompraDetalle::create([
            'taller_id' => $taller->id,
            'compra_id' => $compra->id,
            'producto_id' => $producto->id,
            'cantidad' => 1,
            'precio_unitario' => 10,
            'iva_porcentaje' => 0,
        ]);

        $compra->recibir($usuario);

        $this->expectException(DomainException::class);
        $compra->fresh()->recibir($usuario);
    }

    public function test_solo_se_anula_una_compra_en_borrador(): void
    {
        [$taller, $usuario, $sucursal, $proveedor, $producto] = $this->base();

        $borrador = $this->compra($taller, $usuario, $sucursal, $proveedor);
        $borrador->anular('Proveedor canceló el pedido');

        $this->assertSame(Compra::ANULADA, $borrador->fresh()->estado);
        $this->assertSame('Proveedor canceló el pedido', $borrador->fresh()->motivo_anulacion);

        $recibida = $this->compra($taller, $usuario, $sucursal, $proveedor);
        CompraDetalle::create([
            'taller_id' => $taller->id,
            'compra_id' => $recibida->id,
            'producto_id' => $producto->id,
            'cantidad' => 1,
            'precio_unitario' => 10,
            'iva_porcentaje' => 0,
        ]);
        $recibida->recibir($usuario);

        $this->expectException(DomainException::class);
        $recibida->fresh()->anular('Error');
    }
}
