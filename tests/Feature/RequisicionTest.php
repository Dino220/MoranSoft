<?php

namespace Tests\Feature;

use App\Models\InventarioSucursal;
use App\Models\OrdenDetalleLote;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Requisicion;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\Inventario;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequisicionTest extends TestCase
{
    use RefreshDatabase;

    private function base(): array
    {
        $taller = Taller::factory()->create();
        $tecnico = Usuario::factory()->create(['taller_id' => $taller->id]);
        $bodeguero = Usuario::factory()->create(['taller_id' => $taller->id]);
        $orden = OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'recibido_por_usuario_id' => $tecnico->id,
        ]);
        $sucursal = Sucursal::withoutGlobalScopes()->findOrFail($orden->sucursal_id);
        $producto = Producto::create([
            'taller_id' => $taller->id,
            'codigo' => 'FTE-32',
            'nombre' => 'Fuente de poder 32 pulgadas',
            'precio_venta' => 25,
            'iva_porcentaje' => 15,
        ]);

        return [$taller, $tecnico, $bodeguero, $orden, $sucursal, $producto];
    }

    private function stock(Sucursal $sucursal, Producto $producto): float
    {
        return (float) InventarioSucursal::withoutGlobalScopes()
            ->where('sucursal_id', $sucursal->id)
            ->where('producto_id', $producto->id)
            ->value('stock');
    }

    public function test_el_tecnico_solicita_materiales_para_una_orden(): void
    {
        [, $tecnico, , $orden, , $producto] = $this->base();

        $requisicion = Requisicion::solicitar($orden, $tecnico, [
            ['producto_id' => $producto->id, 'cantidad' => 2],
        ], 'Para la fuente quemada');

        $this->assertSame(Requisicion::SOLICITADA, $requisicion->estado);
        $this->assertStringStartsWith('REQ-', $requisicion->numero);
        $this->assertSame(1, $requisicion->detalles()->count());
        $this->assertSame($orden->id, $requisicion->orden_servicio_id);
    }

    public function test_aprobar_agrega_la_linea_a_la_orden_y_despacha_por_fifo(): void
    {
        [$taller, $tecnico, $bodeguero, $orden, $sucursal, $producto] = $this->base();
        (new Inventario)->registrarEntrada($sucursal, $producto, 5, 8.00, null, 'FAC-1', $bodeguero);

        $requisicion = Requisicion::solicitar($orden, $tecnico, [
            ['producto_id' => $producto->id, 'cantidad' => 2],
        ]);

        $requisicion->aprobar($bodeguero);

        $this->assertSame(Requisicion::APROBADA, $requisicion->fresh()->estado);
        $this->assertSame($bodeguero->id, $requisicion->fresh()->resuelta_por_usuario_id);
        $this->assertSame(3.0, $this->stock($sucursal, $producto));

        $linea = $requisicion->detalles()->firstOrFail();
        $this->assertNotNull($linea->orden_detalle_id);
        $this->assertSame(1, OrdenDetalleLote::withoutGlobalScopes()->where('orden_detalle_id', $linea->orden_detalle_id)->count());

        // 2 x 25 = 50 más 15 % de IVA = 57.50
        $this->assertEquals(57.5, (float) $orden->fresh()->total);
    }

    public function test_sin_stock_suficiente_no_se_aplica_nada(): void
    {
        [, $tecnico, $bodeguero, $orden, $sucursal, $producto] = $this->base();
        (new Inventario)->registrarEntrada($sucursal, $producto, 1, 8.00, null, null, $bodeguero);

        $requisicion = Requisicion::solicitar($orden, $tecnico, [
            ['producto_id' => $producto->id, 'cantidad' => 3],
        ]);

        try {
            $requisicion->aprobar($bodeguero);
            $this->fail('Se esperaba una DomainException por stock insuficiente.');
        } catch (DomainException) {
            $this->assertSame(Requisicion::SOLICITADA, $requisicion->fresh()->estado);
            $this->assertSame(0, $orden->detalles()->count());
            $this->assertSame(1.0, $this->stock($sucursal, $producto));
        }
    }

    public function test_rechazar_exige_motivo_y_cierra_la_requisicion(): void
    {
        [, $tecnico, $bodeguero, $orden, , $producto] = $this->base();

        $requisicion = Requisicion::solicitar($orden, $tecnico, [
            ['producto_id' => $producto->id, 'cantidad' => 1],
        ]);

        try {
            $requisicion->rechazar($bodeguero, '  ');
            $this->fail('Se esperaba error por falta de motivo.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $requisicion->rechazar($bodeguero, 'No hay presupuesto');

        $this->assertSame(Requisicion::RECHAZADA, $requisicion->fresh()->estado);
        $this->assertSame('No hay presupuesto', $requisicion->fresh()->motivo_rechazo);

        $this->expectException(DomainException::class);
        $requisicion->fresh()->aprobar($bodeguero);
    }

    public function test_no_se_piden_materiales_para_ordenes_cerradas_ni_sin_productos(): void
    {
        [, $tecnico, , $orden, , $producto] = $this->base();

        try {
            Requisicion::solicitar($orden, $tecnico, []);
            $this->fail('Se esperaba error por requisición vacía.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        try {
            Requisicion::solicitar($orden, $tecnico, [['producto_id' => $producto->id, 'cantidad' => 0]]);
            $this->fail('Se esperaba error por cantidad cero.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $orden->forceFill(['estado' => OrdenServicio::ESTADO_CANCELADO])->saveQuietly();

        $this->expectException(DomainException::class);
        Requisicion::solicitar($orden, $tecnico, [['producto_id' => $producto->id, 'cantidad' => 1]]);
    }
}
