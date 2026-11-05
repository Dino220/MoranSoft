<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Marca;
use App\Models\ModeloEquipo;
use App\Models\ReglaAgente;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\CatalogoEquiposSeeder;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CotizacionAsistidaTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private Sucursal $sucursal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class, CatalogoEquiposSeeder::class]);
        $this->taller = Taller::factory()->create();
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);
        $this->sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
    }

    private function datosBase(array $extra = []): array
    {
        return array_merge(['sucursal_id' => $this->sucursal->id], $extra);
    }

    public function test_el_formulario_muestra_marcas_modelos_y_fallas(): void
    {
        ReglaAgente::create(['taller_id' => null, 'nombre' => 'TV no enciende', 'sintomas' => 'no enciende', 'causa_probable' => 'Fuente dañada', 'accion_sugerida' => 'Revisar fuente']);

        $this->actingAs($this->propietario)->get('/cotizaciones/nueva')
            ->assertOk()
            ->assertSee('¿Quién trae el televisor?')
            ->assertSee('Samsung')
            ->assertSee('UN43T5300')
            ->assertSee('TV no enciende');
    }

    public function test_el_buscador_encuentra_clientes_por_nombre_o_cedula(): void
    {
        Cliente::create(['taller_id' => $this->taller->id, 'identificacion' => '0912345678', 'nombres' => 'María', 'apellidos' => 'Pérez', 'celular' => '0991112222']);

        $this->actingAs($this->propietario)->getJson('/cotizaciones/clientes?q=mar per')
            ->assertOk()->assertJsonPath('0.nombre', 'María Pérez');

        $this->actingAs($this->propietario)->getJson('/cotizaciones/clientes?q=0912')
            ->assertOk()->assertJsonCount(1);

        $this->actingAs($this->propietario)->getJson('/cotizaciones/clientes?q=m')->assertOk()->assertExactJson([]);
    }

    public function test_crea_cliente_equipo_y_modelo_nuevos_con_el_servicio_sugerido(): void
    {
        $servicio = Servicio::create(['taller_id' => $this->taller->id, 'codigo' => 'SRV-FUENTE', 'nombre' => 'Cambio de fuente', 'horas_estandar' => 1.5, 'tarifa_hora' => 10, 'activo' => true]);
        $regla = ReglaAgente::create(['taller_id' => null, 'nombre' => 'TV no enciende', 'sintomas' => 'x', 'causa_probable' => 'Fuente', 'accion_sugerida' => 'Revisar', 'servicio_codigo' => 'SRV-FUENTE']);
        $samsung = Marca::query()->where('nombre', 'Samsung')->firstOrFail();

        $respuesta = $this->actingAs($this->propietario)->post('/cotizaciones', $this->datosBase([
            'cliente_nuevo' => ['nombres' => 'Luis', 'apellidos' => 'Mora', 'identificacion' => '0923456789', 'celular' => '0988887777'],
            'equipo_nuevo' => ['marca_id' => $samsung->id, 'modelo' => 'UN99ZZ9999', 'pulgadas' => 55],
            'regla_id' => $regla->id,
            'falla' => 'Se apagó de golpe',
        ]));

        $cotizacion = Cotizacion::query()->latest('id')->firstOrFail();
        $respuesta->assertRedirect(route('cotizaciones.show', $cotizacion->id));

        $this->assertSame('Luis', $cotizacion->cliente->nombres);
        $this->assertDatabaseHas('modelos_equipo', ['nombre' => 'UN99ZZ9999', 'marca_id' => $samsung->id]);
        $this->assertStringContainsString('Se apagó de golpe', (string) $cotizacion->observaciones);
        $this->assertSame(1, $cotizacion->detalles()->where('servicio_id', $servicio->id)->count());
    }

    public function test_un_cliente_nuevo_exige_nombre_y_cedula(): void
    {
        $samsung = Marca::query()->where('nombre', 'Samsung')->firstOrFail();

        $this->actingAs($this->propietario)->post('/cotizaciones', $this->datosBase([
            'cliente_nuevo' => ['nombres' => 'Luis'],
            'equipo_nuevo' => ['marca_id' => $samsung->id, 'modelo' => 'X1'],
        ]))->assertSessionHasErrors('accion');

        $this->assertSame(0, Cotizacion::count());
    }

    public function test_sin_equipo_ni_marca_no_se_crea_la_cotizacion(): void
    {
        $cliente = Cliente::create(['taller_id' => $this->taller->id, 'identificacion' => '0911111111', 'nombres' => 'Ana', 'apellidos' => 'Ruiz']);

        $this->actingAs($this->propietario)->post('/cotizaciones', $this->datosBase(['cliente_id' => $cliente->id]))
            ->assertSessionHasErrors('accion');
    }

    public function test_una_marca_escrita_a_mano_se_crea_en_el_taller(): void
    {
        $this->actingAs($this->propietario)->post('/cotizaciones', $this->datosBase([
            'cliente_nuevo' => ['nombres' => 'Pía', 'identificacion' => '0955555555'],
            'equipo_nuevo' => ['marca_otra' => 'Daewoo', 'modelo' => 'DLH-32'],
        ]))->assertRedirect();

        $marca = Marca::query()->where('nombre', 'Daewoo')->firstOrFail();
        $this->assertSame($this->taller->id, $marca->taller_id);
        $this->assertTrue(ModeloEquipo::query()->where('marca_id', $marca->id)->where('nombre', 'DLH-32')->exists());
    }
}
