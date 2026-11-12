<?php

namespace Tests\Feature;

use App\Models\GastoFijo;
use App\Models\OrdenServicio;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class EquilibrioAlertaTest extends TestCase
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
        $this->tecnico = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolT]);
    }

    public function test_el_equilibrio_se_calcula_con_los_gastos_y_el_margen_estimado(): void
    {
        // Margen del 100% sobre el costo => contribución del 50% => equilibrio = gastos / 0.5
        Servicio::create(['taller_id' => $this->taller->id, 'codigo' => 'S1', 'nombre' => 'S', 'horas_estandar' => 1, 'tarifa_hora' => 10, 'margen_porcentaje' => 100]);

        $this->actingAs($this->propietario)->post('/equilibrio', ['concepto' => 'Internet', 'monto_mensual' => 100])->assertSessionHas('exito');
        $this->actingAs($this->propietario)->post('/equilibrio', ['concepto' => 'Secretaria', 'monto_mensual' => 400])->assertSessionHas('exito');

        $this->actingAs($this->propietario)->get('/equilibrio')->assertOk()
            ->assertSee('Punto de equilibrio')->assertSee('$500.00')->assertSee('$1,000.00')->assertSee('Internet');
    }

    public function test_sin_gastos_se_pide_agregarlos(): void
    {
        $this->actingAs($this->propietario)->get('/equilibrio')->assertOk()->assertSee('Agregue sus gastos fijos');
    }

    public function test_un_gasto_se_puede_quitar(): void
    {
        $g = GastoFijo::create(['taller_id' => $this->taller->id, 'concepto' => 'Luz', 'monto_mensual' => 50, 'activo' => true]);

        $this->actingAs($this->propietario)->delete('/equilibrio/'.$g->id)->assertSessionHas('exito');
        $this->assertSame(0, GastoFijo::count());
    }

    public function test_el_tecnico_no_puede_ver_el_equilibrio(): void
    {
        $this->actingAs($this->tecnico)->get('/equilibrio')->assertForbidden();
    }

    public function test_el_panel_avisa_de_ordenes_sin_actualizar(): void
    {
        $vieja = OrdenServicio::factory()->create(['taller_id' => $this->taller->id, 'recibido_por_usuario_id' => $this->propietario->id, 'tecnico_id' => $this->tecnico->id]);
        $vieja->forceFill(['estado' => OrdenServicio::ESTADO_EN_REPARACION])->saveQuietly();
        DB::table('orden_estados')->where('orden_servicio_id', $vieja->id)->update(['fecha' => now()->subHours(40)]);

        $reciente = OrdenServicio::factory()->create(['taller_id' => $this->taller->id, 'recibido_por_usuario_id' => $this->propietario->id]);

        $html = $this->actingAs($this->propietario)->get('/dashboard')->assertOk()
            ->assertSee('Órdenes sin actualizar hace más de 24 horas')->getContent();

        // El número de la orden reciente sí sale en "Últimas órdenes"; aquí se revisa solo el aviso.
        $aviso = Str::before(Str::after($html, 'Órdenes sin actualizar hace más de 24 horas'), '</section>');
        $this->assertStringContainsString($vieja->numero, $aviso);
        $this->assertStringNotContainsString($reciente->numero, $aviso);
    }

    public function test_solo_los_tecnicos_aparecen_para_asignar(): void
    {
        $secretaria = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => Rol::query()->where('nombre', 'BODEGUERO')->whereNull('taller_id')->value('id'), 'nombres' => 'Zulema Bodega']);
        $orden = OrdenServicio::factory()->create(['taller_id' => $this->taller->id, 'recibido_por_usuario_id' => $this->propietario->id]);

        $this->actingAs($this->propietario)->get('/ordenes/'.$orden->id)->assertOk()
            ->assertSee($this->tecnico->nombres)->assertDontSee('Zulema Bodega');
    }
}
