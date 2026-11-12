<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Equipo;
use App\Models\OrdenServicio;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\SesionTrabajo;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PantallasTecnicoTest extends TestCase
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
        $rolPropietario = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $rolTecnico = (int) Rol::query()->where('nombre', 'TECNICO')->whereNull('taller_id')->value('id');

        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolPropietario]);
        $this->tecnico = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolTecnico, 'costo_hora' => 6]);
    }

    private function orden(array $extra = []): OrdenServicio
    {
        return OrdenServicio::factory()->create($extra + [
            'taller_id' => $this->taller->id,
            'recibido_por_usuario_id' => $this->propietario->id,
        ]);
    }

    public function test_el_tecnico_solo_ve_las_ordenes_que_tiene_asignadas(): void
    {
        $suya = $this->orden(['tecnico_id' => $this->tecnico->id]);
        $ajena = $this->orden();

        $this->actingAs($this->tecnico)->get('/ordenes')
            ->assertOk()->assertSee($suya->numero)->assertDontSee($ajena->numero);

        $this->actingAs($this->tecnico)->get('/ordenes/'.$ajena->id)->assertForbidden();
        $this->actingAs($this->tecnico)->get('/ordenes/'.$suya->id)->assertOk();
    }

    public function test_el_propietario_asigna_un_tecnico(): void
    {
        $orden = $this->orden();

        $this->actingAs($this->propietario)
            ->post('/ordenes/'.$orden->id.'/tecnico', ['tecnico_id' => $this->tecnico->id])
            ->assertSessionHas('exito');

        $this->assertSame($this->tecnico->id, (int) $orden->fresh()->tecnico_id);
    }

    public function test_el_tecnico_no_puede_asignar_tecnicos(): void
    {
        $orden = $this->orden(['tecnico_id' => $this->tecnico->id]);

        $this->actingAs($this->tecnico)
            ->post('/ordenes/'.$orden->id.'/tecnico', ['tecnico_id' => $this->tecnico->id])
            ->assertForbidden();
    }

    public function test_el_tecnico_registra_su_tiempo_de_trabajo(): void
    {
        $orden = $this->orden(['tecnico_id' => $this->tecnico->id]);
        $orden->cambiarEstado(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $this->propietario);

        $this->actingAs($this->tecnico)->post('/ordenes/'.$orden->id.'/sesion/iniciar')->assertSessionHas('exito');
        $this->assertNotNull(SesionTrabajo::abiertaDe($this->tecnico));

        $this->actingAs($this->tecnico)->post('/sesion/finalizar')->assertSessionHas('exito');
        $this->assertNull(SesionTrabajo::abiertaDe($this->tecnico));
    }

    public function test_no_se_empieza_a_trabajar_en_una_orden_recien_recibida(): void
    {
        $orden = $this->orden(['tecnico_id' => $this->tecnico->id]);

        $this->actingAs($this->tecnico)->post('/ordenes/'.$orden->id.'/sesion/iniciar')->assertSessionHasErrors('accion');
    }

    public function test_el_tecnico_guarda_una_nota(): void
    {
        $orden = $this->orden(['tecnico_id' => $this->tecnico->id]);

        $this->actingAs($this->tecnico)
            ->post('/ordenes/'.$orden->id.'/notas', ['tipo' => 'diagnostico', 'texto' => 'Falla en la fuente de poder.'])
            ->assertSessionHas('exito');

        $this->actingAs($this->tecnico)->get('/ordenes/'.$orden->id)->assertSee('Falla en la fuente de poder.');
    }

    public function test_se_crea_una_cotizacion_y_se_le_agregan_lineas(): void
    {
        $sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
        $cliente = Cliente::factory()->create(['taller_id' => $this->taller->id]);
        $equipo = Equipo::factory()->create(['taller_id' => $this->taller->id, 'cliente_id' => $cliente->id]);

        $this->actingAs($this->propietario)->get('/cotizaciones/nueva')->assertOk()->assertSee('Nueva cotización');

        $this->actingAs($this->propietario)
            ->post('/cotizaciones', ['equipo_id' => $equipo->id, 'sucursal_id' => $sucursal->id])
            ->assertSessionHas('exito');

        $cotizacion = Cotizacion::firstOrFail();
        $this->assertSame($cliente->id, (int) $cotizacion->cliente_id);

        $this->actingAs($this->propietario)
            ->post('/cotizaciones/'.$cotizacion->id.'/lineas', [
                'tipo' => 'repuesto', 'descripcion' => 'Tarjeta T-CON', 'cantidad' => 2, 'precio_unitario' => 50,
            ])->assertSessionHas('exito');

        $this->assertSame(100.0, (float) $cotizacion->fresh()->subtotal);

        $linea = $cotizacion->detalles()->firstOrFail();
        $this->actingAs($this->propietario)->delete('/cotizaciones/'.$cotizacion->id.'/lineas/'.$linea->id)->assertSessionHas('exito');
        $this->assertSame(0.0, (float) $cotizacion->fresh()->subtotal);
    }

    public function test_una_linea_con_servicio_toma_el_precio_sugerido(): void
    {
        $sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
        $cliente = Cliente::factory()->create(['taller_id' => $this->taller->id]);
        $equipo = Equipo::factory()->create(['taller_id' => $this->taller->id, 'cliente_id' => $cliente->id]);
        $cotizacion = Cotizacion::create([
            'taller_id' => $this->taller->id, 'sucursal_id' => $sucursal->id,
            'cliente_id' => $cliente->id, 'equipo_id' => $equipo->id,
        ]);
        // Costo: 2 h × $10 = $20, con margen del 30 % el precio sugerido es $26.
        $servicio = Servicio::create([
            'taller_id' => $this->taller->id, 'codigo' => 'SRV-1', 'nombre' => 'Cambio de panel',
            'horas_estandar' => 2, 'tarifa_hora' => 10, 'margen_porcentaje' => 30,
        ]);

        $this->actingAs($this->propietario)
            ->post('/cotizaciones/'.$cotizacion->id.'/lineas', ['servicio_id' => $servicio->id, 'tipo' => 'otro', 'cantidad' => 1])
            ->assertSessionHas('exito');

        $this->assertSame(26.0, (float) $cotizacion->fresh()->subtotal);
    }

    public function test_una_linea_sin_precio_ni_servicio_se_rechaza(): void
    {
        $sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
        $cliente = Cliente::factory()->create(['taller_id' => $this->taller->id]);
        $equipo = Equipo::factory()->create(['taller_id' => $this->taller->id, 'cliente_id' => $cliente->id]);
        $cotizacion = Cotizacion::create([
            'taller_id' => $this->taller->id, 'sucursal_id' => $sucursal->id,
            'cliente_id' => $cliente->id, 'equipo_id' => $equipo->id,
        ]);

        $this->actingAs($this->propietario)
            ->post('/cotizaciones/'.$cotizacion->id.'/lineas', ['tipo' => 'repuesto', 'cantidad' => 1])
            ->assertSessionHasErrors('accion');
    }
}
