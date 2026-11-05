<?php

namespace Tests\Feature;

use App\Models\OrdenServicio;
use App\Models\Rol;
use App\Models\SesionTrabajo;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MesaTrabajoTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private Usuario $tecnico;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
        $rolP = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $rolT = (int) Rol::query()->where('nombre', 'TECNICO')->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolP]);
        $this->tecnico = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolT, 'costo_hora' => 6]);
    }

    private function orden(string $estado, array $extra = []): OrdenServicio
    {
        $orden = OrdenServicio::factory()->create($extra + [
            'taller_id' => $this->taller->id,
            'recibido_por_usuario_id' => $this->propietario->id,
        ]);
        $orden->forceFill(['estado' => $estado])->saveQuietly();

        return $orden;
    }

    public function test_el_tecnico_solo_ve_sus_ordenes_en_el_tablero(): void
    {
        $suya = $this->orden(OrdenServicio::ESTADO_EN_REPARACION, ['tecnico_id' => $this->tecnico->id]);
        $ajena = $this->orden(OrdenServicio::ESTADO_EN_REPARACION);

        $this->actingAs($this->tecnico)->get('/mesa')
            ->assertOk()->assertSee($suya->numero)->assertDontSee($ajena->numero);
    }

    public function test_el_propietario_ve_todo_el_taller_y_puede_filtrar(): void
    {
        $suya = $this->orden(OrdenServicio::ESTADO_EN_DIAGNOSTICO, ['tecnico_id' => $this->tecnico->id]);
        $otra = $this->orden(OrdenServicio::ESTADO_RECIBIDO);

        $this->actingAs($this->propietario)->get('/mesa')->assertOk()->assertSee($suya->numero)->assertSee($otra->numero);
        $this->actingAs($this->propietario)->get('/mesa?mias=1')->assertOk()->assertDontSee($suya->numero);
    }

    public function test_con_una_sesion_abierta_se_muestra_el_cronometro(): void
    {
        $orden = $this->orden(OrdenServicio::ESTADO_EN_REPARACION, ['tecnico_id' => $this->tecnico->id]);
        SesionTrabajo::iniciar($orden, $this->tecnico);

        $this->actingAs($this->tecnico)->get('/mesa')
            ->assertOk()->assertSee('Trabajando ahora')->assertSee('Terminar de trabajar');
    }

    public function test_un_visitante_es_enviado_al_login(): void
    {
        $this->get('/mesa')->assertRedirect('/login');
    }

    public function test_las_ordenes_se_agrupan_por_lo_que_hay_que_hacer(): void
    {
        $this->orden(OrdenServicio::ESTADO_RECIBIDO);
        $this->orden(OrdenServicio::ESTADO_ESPERANDO_APROBACION);
        $this->orden(OrdenServicio::ESTADO_LISTO);

        $this->actingAs($this->propietario)->get('/mesa')
            ->assertOk()
            ->assertSee('Para trabajar ahora')->assertSee('Recién recibidas')
            ->assertSee('Esperando al cliente')->assertSee('Listas para entregar')
            ->assertSee('Pasar a diagnóstico')
            ->assertSee('¿Cómo se usa la mesa de trabajo?');
    }

    public function test_sugiere_el_siguiente_trabajo_al_tecnico(): void
    {
        $orden = $this->orden(OrdenServicio::ESTADO_EN_DIAGNOSTICO, ['tecnico_id' => $this->tecnico->id]);

        $this->actingAs($this->tecnico)->get('/mesa')
            ->assertOk()->assertSee('Su siguiente trabajo')->assertSee($orden->numero)->assertSee('Empezar a trabajar');
    }
}
