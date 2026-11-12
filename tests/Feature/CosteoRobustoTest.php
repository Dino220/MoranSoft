<?php

namespace Tests\Feature;

use App\Models\CosteoHistorial;
use App\Models\GastoFijo;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\ServicioInsumo;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\Costeo;
use App\Services\Inventario;
use App\Services\ParametrosTaller;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CosteoRobustoTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $usuario;

    private Sucursal $sucursal;

    private Producto $pantalla;

    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->usuario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);
        $this->sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
        $this->pantalla = Producto::create(['taller_id' => $this->taller->id, 'codigo' => 'LED', 'nombre' => 'Tira LED', 'unidad' => 'unidad', 'precio_venta' => 30, 'iva_porcentaje' => 15, 'activo' => true]);
        $this->servicio = Servicio::create(['taller_id' => $this->taller->id, 'codigo' => 'SRV', 'nombre' => 'Cambio de LED', 'horas_estandar' => 2, 'tarifa_hora' => 10, 'margen_porcentaje' => 50]);
        ServicioInsumo::create(['taller_id' => $this->taller->id, 'servicio_id' => $this->servicio->id, 'producto_id' => $this->pantalla->id, 'cantidad' => 2]);
    }

    private function comprar(float $cantidad, float $costo): void
    {
        (new Inventario)->registrarEntrada($this->sucursal, $this->pantalla, $cantidad, $costo, null, null, $this->usuario);
    }

    private function parametro(string $clave, int|float $valor): void
    {
        (new ParametrosTaller)->establecer($this->taller, $clave, $valor, $this->usuario);
    }

    public function test_por_defecto_el_resultado_es_el_de_siempre(): void
    {
        $this->comprar(10, 5);

        $c = $this->servicio->costear($this->sucursal);

        // 2 x 5 = 10 de insumos + 2 h x 10 = 20 de mano de obra = 30; con 50 % de margen, 45.
        $this->assertEqualsWithDelta(30.0, $c['costo_total'], 0.001);
        $this->assertEqualsWithDelta(45.0, $c['precio_sugerido'], 0.001);
        $this->assertEqualsWithDelta(0.0, $c['merma'], 0.001);
        $this->assertEqualsWithDelta(0.0, $c['costo_indirecto'], 0.001);
        $this->assertEqualsWithDelta(33.33, $c['margen_sobre_precio'], 0.01);
    }

    public function test_los_tres_metodos_de_costo(): void
    {
        $this->comprar(10, 4);   // lote viejo
        $this->comprar(10, 6);
        $this->comprar(10, 8);   // último

        $costeo = app(Costeo::class);

        $this->assertEqualsWithDelta(8.0, $costeo->costoUnitario($this->sucursal, $this->pantalla, Costeo::METODO_ULTIMO), 0.001);
        $this->assertEqualsWithDelta(6.0, $costeo->costoUnitario($this->sucursal, $this->pantalla, Costeo::METODO_PROMEDIO), 0.001);
        $this->assertEqualsWithDelta(8.0, $costeo->costoUnitario($this->sucursal, $this->pantalla, Costeo::METODO_MAXIMO_RECIENTE), 0.001);

        $this->parametro('metodo_costo', 2);
        $this->assertEqualsWithDelta(2 * 6.0 + 20.0, $this->servicio->costear($this->sucursal)['costo_total'], 0.001);
    }

    public function test_la_merma_y_los_gastos_fijos_entran_al_costo(): void
    {
        $this->comprar(10, 5);
        GastoFijo::create(['taller_id' => $this->taller->id, 'concepto' => 'Arriendo', 'monto_mensual' => 600, 'activo' => true]);
        $this->parametro('merma_porcentaje', 10);
        $this->parametro('gastos_fijos_en_costo', 1);
        $this->parametro('horas_productivas_mes', 120);  // 600 / 120 = 5 por hora

        $c = $this->servicio->costear($this->sucursal);

        $this->assertEqualsWithDelta(1.0, $c['merma'], 0.001);             // 10 % de 10
        $this->assertEqualsWithDelta(10.0, $c['costo_indirecto'], 0.001);  // 2 h x 5
        $this->assertEqualsWithDelta(41.0, $c['costo_total'], 0.001);      // 10 + 1 + 20 + 10
        $this->assertEqualsWithDelta(61.5, $c['precio_sugerido'], 0.001);
    }

    public function test_los_repuestos_recuperados_de_equipos_abandonados_no_fijan_el_costo(): void
    {
        $this->comprar(5, 7);
        (new Inventario)->registrarAbandono($this->sucursal, $this->pantalla, 3, $this->usuario, 'Equipo abandonado');

        $this->assertEqualsWithDelta(7.0, (new Inventario)->ultimoCosto($this->sucursal, $this->pantalla), 0.001);
        $this->assertEqualsWithDelta(7.0, app(Costeo::class)->costoUnitario($this->sucursal, $this->pantalla, Costeo::METODO_PROMEDIO), 0.001);
    }

    public function test_avisa_cuando_un_insumo_cambia_de_precio_mas_que_el_umbral(): void
    {
        $this->comprar(5, 10);
        $this->comprar(5, 12);   // +20 %

        $otro = Producto::create(['taller_id' => $this->taller->id, 'codigo' => 'CAB', 'nombre' => 'Cable', 'unidad' => 'unidad', 'precio_venta' => 3, 'iva_porcentaje' => 15, 'activo' => true]);
        (new Inventario)->registrarEntrada($this->sucursal, $otro, 5, 1.00, null, null, $this->usuario);
        (new Inventario)->registrarEntrada($this->sucursal, $otro, 5, 1.05, null, null, $this->usuario);  // +5 %: no avisa

        $v = app(Costeo::class)->variaciones($this->sucursal);

        $this->assertCount(1, $v);
        $this->assertSame('Tira LED', $v->first()['producto']);
        $this->assertEqualsWithDelta(20.0, $v->first()['variacion'], 0.01);
        $this->assertSame(1, $v->first()['servicios']);
    }

    public function test_guarda_fotos_del_costeo_al_editar_y_manualmente(): void
    {
        $this->comprar(10, 5);

        $this->actingAs($this->usuario)->patch(route('costeo.update', $this->servicio->id), [
            'horas_estandar' => 3, 'tarifa_hora' => 10, 'margen_porcentaje' => 50, 'sucursal' => $this->sucursal->id,
        ])->assertSessionHas('exito');

        $this->assertSame(1, CosteoHistorial::count());
        $this->assertEqualsWithDelta(40.0, (float) CosteoHistorial::first()->costo_total, 0.001);

        $this->actingAs($this->usuario)->post(route('costeo.foto'), ['sucursal' => $this->sucursal->id])->assertSessionHas('exito');
        $this->assertSame(2, CosteoHistorial::count());

        $this->actingAs($this->usuario)->get(route('costeo.index', ['sucursal' => $this->sucursal->id]))
            ->assertOk()->assertSee('Historial de costeos')->assertSee('Último costo de compra');
    }

    public function test_la_pantalla_de_parametros_guarda_y_valida(): void
    {
        $this->actingAs($this->usuario)->get(route('parametros.edit'))
            ->assertOk()->assertSee('Cómo se valora el costo de los insumos')->assertSee('Plazo para retirar el equipo');

        $valores = (new ParametrosTaller)->todos($this->taller);
        $valores['metodo_costo'] = 3;
        $valores['merma_porcentaje'] = 8;
        $valores['dias_para_retirar'] = 45;

        $this->actingAs($this->usuario)->put(route('parametros.update'), $valores)->assertRedirect(route('parametros.edit'));

        $p = (new ParametrosTaller)->todos($this->taller->fresh());
        $this->assertEquals(3, $p['metodo_costo']);
        $this->assertEquals(8, $p['merma_porcentaje']);
        $this->assertEquals(45, $p['dias_para_retirar']);

        $valores['metodo_costo'] = 9;
        $this->actingAs($this->usuario)->put(route('parametros.update'), $valores)->assertSessionHasErrors('metodo_costo');
    }
}
