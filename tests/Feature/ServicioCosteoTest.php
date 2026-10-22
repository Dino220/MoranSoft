<?php

namespace Tests\Feature;

use App\Models\InventarioSucursal;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\ServicioInsumo;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\Inventario;
use App\Services\ParametrosTaller;
use App\Services\TrazabilidadRepuestos;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicioCosteoTest extends TestCase
{
    use RefreshDatabase;

    private function base(): array
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $orden = OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'recibido_por_usuario_id' => $usuario->id,
        ]);
        $sucursal = Sucursal::withoutGlobalScopes()->findOrFail($orden->sucursal_id);

        $soldadura = Producto::create([
            'taller_id' => $taller->id, 'codigo' => 'SOL-01', 'nombre' => 'Estaño para soldar',
            'precio_venta' => 6, 'iva_porcentaje' => 15,
        ]);
        $pasta = Producto::create([
            'taller_id' => $taller->id, 'codigo' => 'PAS-01', 'nombre' => 'Pasta térmica',
            'precio_venta' => 15, 'iva_porcentaje' => 15,
        ]);

        $servicio = Servicio::create([
            'taller_id' => $taller->id,
            'codigo' => 'SRV-FTE',
            'nombre' => 'Cambio de fuente de poder',
            'horas_estandar' => 1.5,
            'tarifa_hora' => 10,
            'margen_porcentaje' => 30,
        ]);

        foreach ([[$soldadura, 2], [$pasta, 0.5]] as [$producto, $cantidad]) {
            ServicioInsumo::create([
                'taller_id' => $taller->id,
                'servicio_id' => $servicio->id,
                'producto_id' => $producto->id,
                'cantidad' => $cantidad,
            ]);
        }

        return [$taller, $usuario, $orden, $sucursal, $servicio, $soldadura, $pasta];
    }

    private function stock(Sucursal $sucursal, Producto $producto): float
    {
        return (float) InventarioSucursal::withoutGlobalScopes()
            ->where('sucursal_id', $sucursal->id)
            ->where('producto_id', $producto->id)
            ->value('stock');
    }

    public function test_el_costeo_suma_insumos_mano_de_obra_y_margen(): void
    {
        [, $usuario, , $sucursal, $servicio, $soldadura, $pasta] = $this->base();
        $inventario = new Inventario;
        $inventario->registrarEntrada($sucursal, $soldadura, 10, 4.00, null, null, $usuario);
        $inventario->registrarEntrada($sucursal, $pasta, 4, 10.00, null, null, $usuario);

        $costeo = $servicio->costear($sucursal);

        // Insumos: 2 x 4.00 + 0.5 x 10.00 = 13.00. Mano de obra: 1.5 h x 10.00 = 15.00.
        $this->assertSame(13.0, $costeo['costo_insumos']);
        $this->assertSame(15.0, $costeo['costo_mano_obra']);
        $this->assertSame(28.0, $costeo['costo_total']);
        // 28.00 más 30 % de margen
        $this->assertSame(36.4, $costeo['precio_sugerido']);
        $this->assertSame([], $costeo['insumos_sin_costo']);
    }

    public function test_los_insumos_sin_compras_se_avisan_y_no_suman(): void
    {
        [, $usuario, , $sucursal, $servicio, $soldadura] = $this->base();
        (new Inventario)->registrarEntrada($sucursal, $soldadura, 10, 4.00, null, null, $usuario);

        $costeo = $servicio->costear($sucursal);

        $this->assertSame(8.0, $costeo['costo_insumos']);
        $this->assertSame(['Pasta térmica'], $costeo['insumos_sin_costo']);
    }

    public function test_el_margen_por_defecto_sale_de_los_parametros_del_taller(): void
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);

        $primero = Servicio::create(['taller_id' => $taller->id, 'codigo' => 'A', 'nombre' => 'Servicio A']);
        $this->assertEquals(30, (float) $primero->fresh()->margen_porcentaje);

        (new ParametrosTaller)->establecer($taller, 'margen_servicios_porcentaje', 40, $usuario);

        $segundo = Servicio::create(['taller_id' => $taller->id, 'codigo' => 'B', 'nombre' => 'Servicio B']);
        $this->assertEquals(40, (float) $segundo->fresh()->margen_porcentaje);
    }

    public function test_aplicar_a_la_orden_agrega_el_servicio_y_descuenta_los_insumos(): void
    {
        [, $usuario, $orden, $sucursal, $servicio, $soldadura, $pasta] = $this->base();
        $inventario = new Inventario;
        $inventario->registrarEntrada($sucursal, $soldadura, 10, 4.00, null, null, $usuario);
        $inventario->registrarEntrada($sucursal, $pasta, 4, 10.00, null, null, $usuario);

        $linea = $servicio->aplicarAOrden($orden, $usuario);

        $this->assertSame('mano_obra', $linea->tipo);
        $this->assertSame(3, $orden->detalles()->count());
        $this->assertSame(8.0, $this->stock($sucursal, $soldadura));
        $this->assertSame(3.5, $this->stock($sucursal, $pasta));

        // 36.40 más 15 % de IVA = 41.86; los insumos van sin precio.
        $this->assertEquals(41.86, (float) $orden->fresh()->total);
        // Y el costo real de los insumos queda en la trazabilidad de la orden.
        $this->assertSame(13.0, (new TrazabilidadRepuestos)->costoTotal($orden));
    }

    public function test_si_falta_stock_de_un_insumo_no_se_aplica_nada(): void
    {
        [, $usuario, $orden, $sucursal, $servicio, $soldadura, $pasta] = $this->base();
        $inventario = new Inventario;
        $inventario->registrarEntrada($sucursal, $soldadura, 10, 4.00, null, null, $usuario);
        $inventario->registrarEntrada($sucursal, $pasta, 0.25, 10.00, null, null, $usuario);

        try {
            $servicio->aplicarAOrden($orden, $usuario);
            $this->fail('Se esperaba una DomainException por stock insuficiente.');
        } catch (DomainException) {
            $this->assertSame(0, $orden->detalles()->count());
            $this->assertSame(10.0, $this->stock($sucursal, $soldadura));
        }
    }

    public function test_no_se_aplica_a_ordenes_cerradas_ni_con_servicio_desactivado(): void
    {
        [, $usuario, $orden, , $servicio] = $this->base();

        $servicio->update(['activo' => false]);

        try {
            $servicio->aplicarAOrden($orden, $usuario);
            $this->fail('Se esperaba error por servicio desactivado.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $servicio->update(['activo' => true]);
        $orden->forceFill(['estado' => OrdenServicio::ESTADO_CANCELADO])->saveQuietly();

        $this->expectException(DomainException::class);
        $servicio->aplicarAOrden($orden, $usuario);
    }

    public function test_los_cambios_de_la_formula_quedan_auditados(): void
    {
        [, $usuario, , , $servicio] = $this->base();
        $this->actingAs($usuario);

        $servicio->update(['margen_porcentaje' => 45]);

        $this->assertDatabaseHas('auditorias', [
            'tabla' => 'servicios',
            'registro_id' => $servicio->id,
            'campo' => 'margen_porcentaje',
            'usuario_id' => $usuario->id,
        ]);
    }
}
