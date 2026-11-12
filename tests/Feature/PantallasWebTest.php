<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\CotizacionDetalle;
use App\Models\Equipo;
use App\Models\OrdenServicio;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PantallasWebTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);

        $this->taller = Taller::factory()->create();
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);
    }

    private function cotizacion(): Cotizacion
    {
        $sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
        $cliente = Cliente::factory()->create(['taller_id' => $this->taller->id]);

        $cotizacion = Cotizacion::create([
            'taller_id' => $this->taller->id,
            'sucursal_id' => $sucursal->id,
            'cliente_id' => $cliente->id,
            'equipo_id' => Equipo::factory()->create(['taller_id' => $this->taller->id, 'cliente_id' => $cliente->id])->id,
        ]);

        CotizacionDetalle::create([
            'taller_id' => $this->taller->id,
            'cotizacion_id' => $cotizacion->id,
            'tipo' => 'mano_obra',
            'descripcion' => 'Revisión general',
            'cantidad' => 1,
            'precio_unitario' => 100,
            'descuento' => 0,
            'iva_porcentaje' => 15,
        ]);

        return $cotizacion->fresh();
    }

    public function test_la_pagina_de_inicio_y_el_login_se_muestran(): void
    {
        $this->get('/')->assertOk()->assertSee('Reparación de televisores en Guayaquil');
        $this->get('/login')->assertOk()->assertSee('Iniciar sesión');
    }

    public function test_el_formulario_de_inicio_lleva_al_seguimiento_con_el_codigo(): void
    {
        $this->get('/consultar?codigo=abcde-12345')->assertRedirect(route('seguimiento.publico', 'ABCDE12345'));
        $this->get('/consultar?codigo=')->assertRedirect(route('inicio'));
    }

    public function test_robots_y_sitemap_dejan_fuera_las_paginas_privadas(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('inicio'), false);
        $this->assertStringContainsString('Disallow: /s/', file_get_contents(public_path('robots.txt')));
    }

    public function test_el_panel_exige_iniciar_sesion_y_lista_ordenes(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        $orden = OrdenServicio::factory()->create([
            'taller_id' => $this->taller->id,
            'recibido_por_usuario_id' => $this->propietario->id,
        ]);

        $this->actingAs($this->propietario)->get('/dashboard')->assertOk()->assertSee('Panel');
        $this->actingAs($this->propietario)->get('/ordenes')->assertOk()->assertSee($orden->numero);
        $this->actingAs($this->propietario)->get('/ordenes/'.$orden->id)->assertOk()->assertSee($orden->numero);
    }

    public function test_el_propietario_cambia_el_estado_de_una_orden(): void
    {
        $orden = OrdenServicio::factory()->create([
            'taller_id' => $this->taller->id,
            'recibido_por_usuario_id' => $this->propietario->id,
        ]);

        $this->actingAs($this->propietario)
            ->post('/ordenes/'.$orden->id.'/estado', ['estado' => OrdenServicio::ESTADO_EN_DIAGNOSTICO])
            ->assertSessionHas('exito');

        $this->assertSame(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $orden->fresh()->estado);
    }

    public function test_un_cambio_de_estado_no_permitido_muestra_el_error(): void
    {
        $orden = OrdenServicio::factory()->create([
            'taller_id' => $this->taller->id,
            'recibido_por_usuario_id' => $this->propietario->id,
        ]);

        $this->actingAs($this->propietario)
            ->post('/ordenes/'.$orden->id.'/estado', ['estado' => OrdenServicio::ESTADO_LISTO])
            ->assertSessionHasErrors('estado');
    }

    public function test_la_cotizacion_se_ajusta_desde_la_pantalla(): void
    {
        $cotizacion = $this->cotizacion();

        $this->actingAs($this->propietario)->get('/cotizaciones')->assertOk()->assertSee($cotizacion->numero);
        $this->actingAs($this->propietario)->get('/cotizaciones/'.$cotizacion->id)->assertOk()->assertSee('Ganancia');

        $this->actingAs($this->propietario)
            ->post('/cotizaciones/'.$cotizacion->id.'/ajuste', ['ajuste_tipo' => 'PORCENTAJE', 'ajuste_valor' => 10])
            ->assertSessionHas('exito');

        $this->assertSame(110.0, (float) $cotizacion->fresh()->subtotal);
    }

    public function test_un_ajuste_invalido_se_rechaza(): void
    {
        $cotizacion = $this->cotizacion();

        $this->actingAs($this->propietario)
            ->post('/cotizaciones/'.$cotizacion->id.'/ajuste', ['ajuste_tipo' => 'PORCENTAJE', 'ajuste_valor' => 150])
            ->assertSessionHasErrors('accion');
    }
}
