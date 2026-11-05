<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\InventarioSucursal;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprasStockTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private Sucursal $sucursal;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);
        $this->sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
        $this->producto = Producto::create([
            'taller_id' => $this->taller->id, 'codigo' => 'FUE-43', 'nombre' => 'Fuente 43"', 'unidad' => 'unidad',
            'precio_venta' => 40, 'iva_porcentaje' => 15, 'requiere_serie' => false, 'activo' => true,
        ]);
    }

    private function datosCompra(array $extra = []): array
    {
        return $extra + [
            'sucursal_id' => $this->sucursal->id,
            'proveedor_nuevo' => 'Importadora Sur',
            'fecha_compra' => now()->toDateString(),
            'lineas' => [['producto_id' => $this->producto->id, 'cantidad' => 5, 'costo' => 20]],
        ];
    }

    public function test_el_formulario_de_nueva_compra_carga(): void
    {
        $this->actingAs($this->propietario)->get('/compras/nueva')
            ->assertOk()->assertSee('¿Cómo se llena el stock?')->assertSee('FUE-43');
    }

    public function test_una_compra_recibida_sube_el_stock(): void
    {
        $this->actingAs($this->propietario)->post('/compras', $this->datosCompra(['recibir' => 1]))->assertSessionHasNoErrors();

        $compra = Compra::query()->firstOrFail();
        $this->assertSame(Compra::RECIBIDA, $compra->estado);
        $this->assertSame('Importadora Sur', Proveedor::query()->firstOrFail()->nombre);
        $this->assertEquals(5, InventarioSucursal::query()->where('producto_id', $this->producto->id)->value('stock'));
    }

    public function test_una_compra_en_borrador_no_toca_el_stock_hasta_recibirla(): void
    {
        $this->actingAs($this->propietario)->post('/compras', $this->datosCompra())->assertSessionHasNoErrors();

        $compra = Compra::query()->firstOrFail();
        $this->assertSame(Compra::BORRADOR, $compra->estado);
        $this->assertSame(0, InventarioSucursal::query()->count());

        $this->actingAs($this->propietario)->post('/compras/'.$compra->id.'/recibir')->assertSessionHas('exito');
        $this->assertEquals(5, InventarioSucursal::query()->where('producto_id', $this->producto->id)->value('stock'));
    }

    public function test_la_compra_exige_proveedor_y_al_menos_una_linea(): void
    {
        $this->actingAs($this->propietario)->post('/compras', $this->datosCompra(['proveedor_nuevo' => '']))->assertSessionHasErrors('proveedor_id');
        $this->actingAs($this->propietario)->post('/compras', $this->datosCompra(['lineas' => []]))->assertSessionHasErrors('lineas');
        $this->assertSame(0, Compra::query()->count());
    }

    public function test_se_crea_un_producto_y_no_se_repite_el_codigo(): void
    {
        $datos = ['codigo' => 'tcon-55', 'nombre' => 'T-CON 55"', 'unidad' => 'unidad', 'precio_venta' => 50, 'iva_porcentaje' => 15];

        $this->actingAs($this->propietario)->post('/productos', $datos)->assertRedirect('/productos');
        $this->assertTrue(Producto::query()->where('codigo', 'TCON-55')->exists());

        $this->actingAs($this->propietario)->post('/productos', $datos)->assertSessionHasErrors('codigo');
    }

    public function test_se_ajusta_el_stock_con_un_conteo_fisico(): void
    {
        $this->actingAs($this->propietario)->post('/compras', $this->datosCompra(['recibir' => 1]));
        $registro = InventarioSucursal::query()->firstOrFail();

        $this->actingAs($this->propietario)->post('/inventario/'.$registro->id.'/ajustar', ['cantidad_real' => 3, 'motivo' => 'Conteo físico'])
            ->assertSessionHas('exito');
        $this->assertEquals(3, $registro->fresh()->stock);

        $this->actingAs($this->propietario)->post('/inventario/'.$registro->id.'/ajustar', ['cantidad_real' => 1, 'motivo' => ''])
            ->assertSessionHasErrors('motivo');

        $this->actingAs($this->propietario)->post('/inventario/'.$registro->id.'/minimo', ['stock_minimo' => 4])->assertSessionHas('exito');
        $this->assertEquals(4, $registro->fresh()->stock_minimo);
    }
}
