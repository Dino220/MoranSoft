<?php

namespace Tests\Feature;

use App\Models\OrdenServicio;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiltroSucursalTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private Sucursal $matriz;

    private Sucursal $norte;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);
        $this->matriz = Sucursal::factory()->create(['taller_id' => $this->taller->id, 'nombre' => 'Matriz Centro', 'es_matriz' => true]);
        $this->norte = Sucursal::factory()->create(['taller_id' => $this->taller->id, 'nombre' => 'Sucursal Norte']);
    }

    private function orden(Sucursal $sucursal): OrdenServicio
    {
        return OrdenServicio::factory()->create([
            'taller_id' => $this->taller->id,
            'sucursal_id' => $sucursal->id,
            'recibido_por_usuario_id' => $this->propietario->id,
        ]);
    }

    public function test_las_ordenes_se_acotan_a_la_sucursal_elegida(): void
    {
        $enMatriz = $this->orden($this->matriz);
        $enNorte = $this->orden($this->norte);

        $this->actingAs($this->propietario)->get('/ordenes')->assertOk()->assertSee($enMatriz->numero)->assertSee($enNorte->numero);
        $this->actingAs($this->propietario)->get('/ordenes?sucursal='.$this->norte->id)
            ->assertOk()->assertSee($enNorte->numero)->assertDontSee($enMatriz->numero);
    }

    public function test_la_mesa_se_acota_a_la_sucursal_elegida(): void
    {
        $enMatriz = $this->orden($this->matriz);
        $enNorte = $this->orden($this->norte);
        $enMatriz->forceFill(['estado' => OrdenServicio::ESTADO_EN_REPARACION])->saveQuietly();
        $enNorte->forceFill(['estado' => OrdenServicio::ESTADO_EN_REPARACION])->saveQuietly();

        $this->actingAs($this->propietario)->get('/mesa?sucursal='.$this->matriz->id)
            ->assertOk()->assertSee($enMatriz->numero)->assertDontSee($enNorte->numero);
    }

    public function test_el_panel_y_los_reportes_aceptan_el_filtro_y_ofrecen_el_selector(): void
    {
        $this->actingAs($this->propietario)->get('/dashboard?sucursal='.$this->norte->id)
            ->assertOk()->assertSee('Todas las sucursales')->assertSee('Sucursal Norte');
        $this->actingAs($this->propietario)->get('/reportes?sucursal='.$this->norte->id)->assertOk();
    }

    public function test_un_id_de_sucursal_inexistente_se_ignora(): void
    {
        $orden = $this->orden($this->matriz);

        $this->actingAs($this->propietario)->get('/ordenes?sucursal=99999')->assertOk()->assertSee($orden->numero);
    }
}
