<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportesWebTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $propietario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $taller = Taller::factory()->create();
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $taller->id, 'rol_id' => $rol]);
    }

    public function test_el_reporte_carga_con_el_rango_por_defecto(): void
    {
        $this->actingAs($this->propietario)->get('/reportes')
            ->assertOk()->assertSee('Cotizado frente al cierre real')->assertSee('Tiempo trabajado por técnico');
    }

    public function test_un_rango_invalido_no_rompe_la_pantalla(): void
    {
        $this->actingAs($this->propietario)->get('/reportes?desde=no-es-fecha&hasta=2026-01-01')->assertOk();
    }

    public function test_se_descargan_los_cierres_en_csv(): void
    {
        $this->actingAs($this->propietario)->get('/reportes/cierres.csv')
            ->assertOk()->assertDownload();
    }

    public function test_un_visitante_es_enviado_al_login(): void
    {
        $this->get('/reportes')->assertRedirect('/login');
    }
}
