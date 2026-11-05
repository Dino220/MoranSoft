<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SucursalesWebTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private Sucursal $matriz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);
        $this->matriz = Sucursal::factory()->create(['taller_id' => $this->taller->id, 'codigo' => 'MAT', 'nombre' => 'Matriz', 'es_matriz' => true]);
    }

    private function datos(array $extra = []): array
    {
        return $extra + ['codigo' => 'sur', 'nombre' => 'Sucursal Sur', 'direccion' => 'Guayaquil, sur', 'telefono' => '042000000', 'email' => 'sur@taller.test'];
    }

    public function test_se_crea_una_sucursal_y_queda_asignada_a_quien_la_crea(): void
    {
        $this->actingAs($this->propietario)->get('/sucursales')->assertOk()->assertSee('Matriz');

        $this->actingAs($this->propietario)->post('/sucursales', $this->datos())->assertRedirect('/sucursales');

        $nueva = Sucursal::query()->where('codigo', 'SUR')->firstOrFail();
        $this->assertTrue($nueva->activo);
        $this->assertTrue($this->propietario->sucursales()->whereKey($nueva->id)->exists());
    }

    public function test_el_codigo_no_se_repite_en_el_taller(): void
    {
        $this->actingAs($this->propietario)->post('/sucursales', $this->datos(['codigo' => 'mat']))->assertSessionHasErrors('codigo');
        $this->assertSame(1, Sucursal::query()->count());
    }

    public function test_marcar_otra_matriz_deja_una_sola(): void
    {
        $this->actingAs($this->propietario)->post('/sucursales', $this->datos(['es_matriz' => 1]))->assertRedirect('/sucursales');

        $this->assertSame(1, Sucursal::query()->where('es_matriz', true)->count());
        $this->assertFalse($this->matriz->fresh()->es_matriz);
    }

    public function test_se_edita_una_sucursal(): void
    {
        $this->actingAs($this->propietario)->get('/sucursales/'.$this->matriz->id.'/editar')->assertOk()->assertSee('Guardar cambios');
        $this->actingAs($this->propietario)->put('/sucursales/'.$this->matriz->id, $this->datos(['codigo' => 'MAT', 'nombre' => 'Matriz Centro', 'es_matriz' => 1]))
            ->assertRedirect('/sucursales');

        $this->assertSame('Matriz Centro', $this->matriz->fresh()->nombre);
    }

    public function test_no_se_desactiva_la_ultima_sucursal_ni_la_matriz(): void
    {
        $this->actingAs($this->propietario)->post('/sucursales/'.$this->matriz->id.'/activo')->assertSessionHasErrors('accion');
        $this->assertTrue($this->matriz->fresh()->activo);

        $otra = Sucursal::factory()->create(['taller_id' => $this->taller->id, 'es_matriz' => false]);
        $this->actingAs($this->propietario)->post('/sucursales/'.$this->matriz->id.'/activo')->assertSessionHasErrors('accion');
        $this->actingAs($this->propietario)->post('/sucursales/'.$otra->id.'/activo')->assertSessionHas('exito');
        $this->assertFalse($otra->fresh()->activo);
    }
}
