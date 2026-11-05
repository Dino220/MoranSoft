<?php

namespace Tests\Feature;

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

class InsumosBaseTest extends TestCase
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

    private function productoConCosto(string $codigo, string $unidad, float $costo): Producto
    {
        $producto = Producto::create(['taller_id' => $this->taller->id, 'codigo' => $codigo, 'nombre' => $codigo, 'unidad' => $unidad, 'precio_venta' => 1, 'iva_porcentaje' => 15, 'activo' => true]);
        InventarioLote::create([
            'taller_id' => $this->taller->id, 'sucursal_id' => $this->sucursal->id, 'producto_id' => $producto->id,
            'referencia_compra' => 'INICIAL', 'costo_unitario' => $costo, 'cantidad_inicial' => 500,
            'cantidad_disponible' => 500, 'fecha_ingreso' => now(),
        ]);

        return $producto;
    }

    public function test_los_insumos_base_se_suman_al_costeo_de_cualquier_servicio(): void
    {
        $servicio = Servicio::create(['taller_id' => $this->taller->id, 'codigo' => 'S1', 'nombre' => 'Servicio', 'horas_estandar' => 1, 'tarifa_hora' => 10, 'margen_porcentaje' => 0]);

        $this->assertSame(10.0, $servicio->costear($this->sucursal)['precio_sugerido']);

        // 20 g de estaño a $0.05 = $1.00 y 10 g de flux a $0.10 = $1.00
        InsumoBase::create(['taller_id' => $this->taller->id, 'producto_id' => $this->productoConCosto('ESTANO', 'g', 0.05)->id, 'cantidad' => 20]);
        InsumoBase::create(['taller_id' => $this->taller->id, 'producto_id' => $this->productoConCosto('FLUX', 'g', 0.10)->id, 'cantidad' => 10]);

        $costeo = $servicio->costear($this->sucursal);

        $this->assertSame(2.0, $costeo['costo_insumos_base']);
        $this->assertSame(12.0, $costeo['precio_sugerido']);
        $this->assertSame([], $costeo['insumos_sin_costo']);
    }

    public function test_un_insumo_base_sin_compras_se_avisa_y_no_suma(): void
    {
        $servicio = Servicio::create(['taller_id' => $this->taller->id, 'codigo' => 'S1', 'nombre' => 'Servicio', 'horas_estandar' => 1, 'tarifa_hora' => 10, 'margen_porcentaje' => 0]);
        $sinCompra = Producto::create(['taller_id' => $this->taller->id, 'codigo' => 'ALC', 'nombre' => 'Alcohol', 'unidad' => 'ml', 'precio_venta' => 1, 'iva_porcentaje' => 15, 'activo' => true]);
        InsumoBase::create(['taller_id' => $this->taller->id, 'producto_id' => $sinCompra->id, 'cantidad' => 30]);

        $costeo = $servicio->costear($this->sucursal);

        $this->assertSame(10.0, $costeo['precio_sugerido']);
        $this->assertSame(['Alcohol'], $costeo['insumos_sin_costo']);
    }

    public function test_se_administra_la_lista_desde_la_pantalla(): void
    {
        $producto = $this->productoConCosto('ESTANO', 'g', 0.05);

        $this->actingAs($this->propietario)->get('/insumos-base')->assertOk()->assertSee('Insumos base de cada trabajo');
        $this->actingAs($this->propietario)->post('/insumos-base', ['producto_id' => $producto->id, 'cantidad' => 25])->assertSessionHas('exito');

        $insumo = InsumoBase::firstOrFail();
        $this->assertSame('25.00', (string) $insumo->cantidad);
        $this->actingAs($this->propietario)->get('/insumos-base')->assertSee('ESTANO');

        $this->actingAs($this->propietario)->delete('/insumos-base/'.$insumo->id)->assertSessionHas('exito');
        $this->assertSame(0, InsumoBase::count());
    }
}
