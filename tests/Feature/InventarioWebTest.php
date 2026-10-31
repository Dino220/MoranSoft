<?php

namespace Tests\Feature;

use App\Models\InventarioSucursal;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventarioWebTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Sucursal $sucursal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
        $this->sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
    }

    private function usuario(string $rol): Usuario
    {
        $rolId = (int) Rol::query()->where('nombre', $rol)->whereNull('taller_id')->value('id');

        return Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolId]);
    }

    private function repuesto(string $codigo, float $stock, float $minimo): void
    {
        $producto = Producto::create([
            'taller_id' => $this->taller->id, 'codigo' => $codigo, 'nombre' => 'Repuesto '.$codigo,
            'unidad' => 'unidad', 'precio_venta' => 10, 'iva_porcentaje' => 0, 'requiere_serie' => false, 'activo' => true,
        ]);
        InventarioSucursal::create([
            'taller_id' => $this->taller->id, 'sucursal_id' => $this->sucursal->id, 'producto_id' => $producto->id,
            'stock' => $stock, 'stock_minimo' => $minimo,
        ]);
    }

    public function test_el_inventario_muestra_el_semaforo_con_texto(): void
    {
        $this->repuesto('R-ROJO', 0, 2);
        $this->repuesto('R-AMAR', 2, 2);
        $this->repuesto('R-VERD', 9, 2);

        $this->actingAs($this->usuario('BODEGUERO'))->get('/inventario')
            ->assertOk()->assertSee('R-ROJO')->assertSee('R-AMAR')->assertSee('R-VERD')
            ->assertSee('Sin stock')->assertSee('Stock bajo')->assertSee('Stock normal');
    }

    public function test_el_filtro_por_estado_deja_solo_los_que_coinciden(): void
    {
        $this->repuesto('R-ROJO', 0, 2);
        $this->repuesto('R-VERD', 9, 2);

        $this->actingAs($this->usuario('BODEGUERO'))->get('/inventario?semaforo=rojo')
            ->assertOk()->assertSee('R-ROJO')->assertDontSee('R-VERD');
    }

    public function test_un_visitante_es_enviado_al_login(): void
    {
        $this->get('/inventario')->assertRedirect('/login');
    }
}
