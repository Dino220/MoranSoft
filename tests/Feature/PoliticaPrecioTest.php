<?php

namespace Tests\Feature;

use App\Models\AmpliacionOrden;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\CotizacionDetalle;
use App\Models\OrdenServicio;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\CotizacionPdf;
use App\Services\ParametrosTaller;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoliticaPrecioTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private OrdenServicio $orden;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);
        $this->orden = OrdenServicio::factory()->create(['taller_id' => $this->taller->id, 'recibido_por_usuario_id' => $this->propietario->id]);
    }

    public function test_por_defecto_el_precio_es_cerrado_y_no_se_proponen_trabajos_extra(): void
    {
        $this->assertTrue((new ParametrosTaller)->precioCerrado($this->taller));

        $this->actingAs($this->propietario)->post('/ordenes/'.$this->orden->id.'/ampliaciones', [
            'descripcion' => 'Cambio de ventilador', 'precio' => 15, 'motivo' => 'El ventilador está trabado',
        ])->assertSessionHasErrors('accion');

        $this->assertSame(0, AmpliacionOrden::count());
        $this->actingAs($this->propietario)->get(route('ordenes.show', $this->orden->id))->assertOk()->assertDontSee('Proponer trabajo');
    }

    public function test_con_la_politica_de_adicionales_se_pueden_proponer(): void
    {
        (new ParametrosTaller)->establecer($this->taller, 'politica_precio', 2, $this->propietario);

        $this->actingAs($this->propietario)->post('/ordenes/'.$this->orden->id.'/ampliaciones', [
            'descripcion' => 'Cambio de ventilador', 'precio' => 15, 'motivo' => 'El ventilador está trabado',
        ])->assertSessionHas('exito');

        $this->assertSame(1, AmpliacionOrden::count());
    }

    public function test_la_nota_de_la_cotizacion_sigue_la_politica(): void
    {
        $sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
        $cliente = Cliente::create(['taller_id' => $this->taller->id, 'identificacion' => '0911111111', 'nombres' => 'Ana', 'apellidos' => 'Ruiz', 'celular' => '0991234567']);
        $cotizacion = Cotizacion::create(['taller_id' => $this->taller->id, 'sucursal_id' => $sucursal->id, 'cliente_id' => $cliente->id]);
        CotizacionDetalle::create(['taller_id' => $this->taller->id, 'cotizacion_id' => $cotizacion->id, 'tipo' => 'otro', 'descripcion' => 'Servicio', 'cantidad' => 1, 'precio_unitario' => 50, 'descuento' => 0, 'iva_porcentaje' => 15]);
        $cotizacion->recalcularTotales();

        $html = view('cotizaciones.pdf', app(CotizacionPdf::class)->datos($cotizacion->fresh()))->render();
        $this->assertStringContainsString('no cambiará durante el trabajo', $html);
        $this->assertStringNotContainsString('puede variar', $html);

        (new ParametrosTaller)->establecer($this->taller, 'politica_precio', 2, $this->propietario);
        $html = view('cotizaciones.pdf', app(CotizacionPdf::class)->datos($cotizacion->fresh()))->render();
        $this->assertStringContainsString('puede variar', $html);

        $this->actingAs($this->propietario)->get(route('cotizaciones.cliente', $cotizacion->id))->assertOk()->assertSee('puede variar');
    }
}
