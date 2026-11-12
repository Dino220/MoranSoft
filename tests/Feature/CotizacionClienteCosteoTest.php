<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\CotizacionDetalle;
use App\Models\InsumoBase;
use App\Models\InventarioLote;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CotizacionClienteCosteoTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private Sucursal $sucursal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);
        $this->sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
    }

    private function cotizacionConGanancia(): Cotizacion
    {
        $estano = Producto::create(['taller_id' => $this->taller->id, 'codigo' => 'ESTANO', 'nombre' => 'Estaño', 'unidad' => 'g', 'precio_venta' => 1, 'iva_porcentaje' => 15, 'activo' => true]);
        InventarioLote::create(['taller_id' => $this->taller->id, 'sucursal_id' => $this->sucursal->id, 'producto_id' => $estano->id, 'referencia_compra' => 'X', 'costo_unitario' => 0.05, 'cantidad_inicial' => 500, 'cantidad_disponible' => 500, 'fecha_ingreso' => now()]);
        InsumoBase::create(['taller_id' => $this->taller->id, 'producto_id' => $estano->id, 'cantidad' => 20]);

        // costo: 1 h x $10 + 20 g x $0.05 = $11
        $servicio = Servicio::create(['taller_id' => $this->taller->id, 'codigo' => 'S1', 'nombre' => 'Cambio de fuente', 'horas_estandar' => 1, 'tarifa_hora' => 10, 'margen_porcentaje' => 30]);
        $cliente = Cliente::create(['taller_id' => $this->taller->id, 'identificacion' => '0911111111', 'nombres' => 'Ana', 'apellidos' => 'Ruiz']);
        $cotizacion = Cotizacion::create(['taller_id' => $this->taller->id, 'sucursal_id' => $this->sucursal->id, 'cliente_id' => $cliente->id]);

        CotizacionDetalle::create([
            'taller_id' => $this->taller->id, 'cotizacion_id' => $cotizacion->id, 'servicio_id' => $servicio->id, 'tipo' => 'mano_obra',
            'descripcion' => 'Cambio de fuente', 'cantidad' => 1, 'precio_unitario' => 20, 'descuento' => 0, 'iva_porcentaje' => 15,
        ]);
        $cotizacion->recalcularTotales();
        $cotizacion->ajustarGanancia(Cotizacion::AJUSTE_PORCENTAJE, 50);

        return $cotizacion->fresh();
    }

    public function test_la_version_del_cliente_no_muestra_ganancia_ni_costos(): void
    {
        $cotizacion = $this->cotizacionConGanancia();
        $this->assertSame('30.00', number_format((float) $cotizacion->subtotal, 2, '.', ''));

        $respuesta = $this->actingAs($this->propietario)->get('/cotizaciones/'.$cotizacion->id.'/cliente')->assertOk();

        $respuesta->assertSee('Cambio de fuente')->assertSee('$30.00')->assertSee('$34.50');
        $respuesta->assertDontSee('ganancia', false)->assertDontSee('Ganancia')->assertDontSee('margen', false)
            ->assertDontSee('Ajuste')->assertDontSee('Solo uso interno')->assertDontSee('Estaño');
    }

    public function test_la_pantalla_interna_muestra_costo_y_ganancia_estimada(): void
    {
        $cotizacion = $this->cotizacionConGanancia();

        // precio al cliente 30.00 - costo 11.00 = 19.00
        $this->actingAs($this->propietario)->get('/cotizaciones/'.$cotizacion->id)->assertOk()
            ->assertSee('Solo uso interno')->assertSee('$11.00')->assertSee('$19.00')->assertSee('Versión para el cliente');
    }

    public function test_el_costeo_muestra_el_desglose_y_permite_ajustar_horas_tarifa_y_margen(): void
    {
        $this->cotizacionConGanancia();
        $servicio = Servicio::firstOrFail();

        $this->actingAs($this->propietario)->get('/costeo')->assertOk()
            ->assertSee('Costeo de servicios')->assertSee('Estaño')->assertSee('Insumo base')->assertSee('$0.05');

        $this->actingAs($this->propietario)->patch('/costeo/'.$servicio->id, ['horas_estandar' => 2, 'tarifa_hora' => 12, 'margen_porcentaje' => 40])
            ->assertSessionHas('exito');

        $servicio->refresh();
        $this->assertSame('24.00', number_format((float) $servicio->horas_estandar * (float) $servicio->tarifa_hora, 2, '.', ''));
        $this->assertSame('40.00', (string) $servicio->margen_porcentaje);
    }

    public function test_la_orden_convertida_no_dice_ajuste_de_ganancia(): void
    {
        $this->assertStringNotContainsString('Ajuste de ganancia', (string) file_get_contents(base_path('app/Models/Cotizacion.php')));
    }
}
