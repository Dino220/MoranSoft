<?php

namespace Tests\Feature;

use App\Models\InventarioLote;
use App\Models\InventarioSucursal;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\Reabastecimiento;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReabastecimientoTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $usuario;

    private Sucursal $sucursal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->usuario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);
        $this->sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
    }

    private function producto(string $codigo, float $stock, float $minimo, ?float $maximo = null, ?Proveedor $proveedor = null, float $costo = 10): Producto
    {
        $producto = Producto::create(['taller_id' => $this->taller->id, 'codigo' => $codigo, 'nombre' => 'Producto '.$codigo, 'unidad' => 'unidad', 'precio_venta' => 20, 'iva_porcentaje' => 15, 'activo' => true]);
        InventarioSucursal::create(['taller_id' => $this->taller->id, 'sucursal_id' => $this->sucursal->id, 'producto_id' => $producto->id, 'stock' => $stock, 'stock_minimo' => $minimo, 'stock_maximo' => $maximo]);

        if ($proveedor) {
            InventarioLote::create(['taller_id' => $this->taller->id, 'sucursal_id' => $this->sucursal->id, 'producto_id' => $producto->id, 'proveedor_id' => $proveedor->id, 'referencia_compra' => 'X', 'costo_unitario' => $costo, 'cantidad_inicial' => 5, 'cantidad_disponible' => 5, 'fecha_ingreso' => now()]);
        }

        return $producto;
    }

    public function test_clasifica_agotado_alerta_pronto_y_omite_lo_sano(): void
    {
        $this->producto('AGO', 0, 4);
        $this->producto('ALE', 3, 4);
        $this->producto('PRO', 5, 4);   // 4 * 1.25 = 5 -> pronto
        $this->producto('OKK', 9, 4);

        $filas = app(Reabastecimiento::class)->pendientes($this->taller)->keyBy('codigo');

        $this->assertSame(['AGO', 'ALE', 'PRO'], $filas->keys()->all());
        $this->assertSame('agotado', $filas['AGO']['estado']);
        $this->assertSame('alerta', $filas['ALE']['estado']);
        $this->assertSame('pronto', $filas['PRO']['estado']);
        $this->assertSame(['agotado' => 1, 'alerta' => 1, 'pronto' => 1], array_intersect_key(app(Reabastecimiento::class)->resumen($filas->values()), ['agotado' => 1, 'alerta' => 1, 'pronto' => 1]));
    }

    public function test_sugiere_cantidad_hasta_el_maximo_o_el_doble_del_minimo_y_estima_el_valor(): void
    {
        $proveedor = Proveedor::create(['taller_id' => $this->taller->id, 'nombre' => 'Norte', 'activo' => true]);
        $this->producto('CON', 2, 4, 20, $proveedor, 5);  // maximo 20 -> pedir 18
        $this->producto('SIN', 1, 4, null, $proveedor, 2); // sin maximo -> objetivo 8 -> pedir 7

        $filas = app(Reabastecimiento::class)->pendientes($this->taller)->keyBy('codigo');

        $this->assertEqualsWithDelta(18.0, $filas['CON']['sugerida'], 0.001);
        $this->assertEqualsWithDelta(90.0, $filas['CON']['valor'], 0.001);
        $this->assertEqualsWithDelta(7.0, $filas['SIN']['sugerida'], 0.001);
        $this->assertEqualsWithDelta(14.0, $filas['SIN']['valor'], 0.001);
        $this->assertSame($proveedor->id, $filas['CON']['proveedor_id']);
    }

    public function test_agrupa_por_proveedor_y_deja_aparte_los_sin_proveedor(): void
    {
        $proveedor = Proveedor::create(['taller_id' => $this->taller->id, 'nombre' => 'Norte', 'activo' => true]);
        $this->producto('UNO', 0, 2, null, $proveedor);
        $this->producto('DOS', 0, 2);

        $servicio = app(Reabastecimiento::class);
        $grupos = $servicio->porProveedor($servicio->pendientes($this->taller));

        $this->assertCount(2, $grupos);
        $this->assertSame('Norte', $grupos->first()['proveedor']);
        $this->assertNull($grupos->last()['proveedor']);
    }

    public function test_la_pantalla_muestra_lo_pendiente_y_exige_permiso(): void
    {
        $this->producto('AGO', 0, 4);

        $this->actingAs($this->usuario)->get(route('reabastecimiento.index'))
            ->assertOk()->assertSee('Qué falta comprar')->assertSee('Producto AGO')->assertSee('Sin proveedor definido');


        $this->actingAs($this->usuario)->get(route('reabastecimiento.index', ['estado' => 'pronto']))
            ->assertOk()->assertDontSee('Producto AGO');

        auth()->logout();
        $this->get(route('reabastecimiento.index'))->assertRedirect(route('login'));
    }
}
