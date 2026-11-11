<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\CotizacionDetalle;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\CotizacionPdf;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CotizacionPdfTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private Cotizacion $cotizacion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create(['nombre' => 'Taller Prueba']);
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);
        $sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
        $cliente = Cliente::create(['taller_id' => $this->taller->id, 'identificacion' => '0911111111', 'nombres' => 'Ana', 'apellidos' => 'Ruiz', 'celular' => '0991234567']);
        $this->cotizacion = Cotizacion::create(['taller_id' => $this->taller->id, 'sucursal_id' => $sucursal->id, 'cliente_id' => $cliente->id]);

        foreach ([['Cambio de fuente', 100, 15], ['Flete', 10, 0]] as [$descripcion, $precio, $iva]) {
            CotizacionDetalle::create([
                'taller_id' => $this->taller->id, 'cotizacion_id' => $this->cotizacion->id, 'tipo' => 'otro',
                'descripcion' => $descripcion, 'cantidad' => 1, 'precio_unitario' => $precio, 'descuento' => 0, 'iva_porcentaje' => $iva,
            ]);
        }

        $this->cotizacion->recalcularTotales();
    }

    public function test_los_subtotales_e_iva_se_separan_por_tarifa(): void
    {
        $servicio = app(CotizacionPdf::class);
        $totales = $servicio->totales($servicio->lineas($this->cotizacion->fresh('detalles')));

        $this->assertEqualsWithDelta(100.0, $totales['subtotales']['15'], 0.001);
        $this->assertEqualsWithDelta(10.0, $totales['subtotales']['0'], 0.001);
        $this->assertEqualsWithDelta(15.0, $totales['ivas']['15'], 0.001);
        $this->assertEqualsWithDelta(125.0, $totales['total'], 0.001);
    }

    public function test_el_ajuste_de_ganancia_va_dentro_de_los_precios_y_el_total_cuadra(): void
    {
        $this->cotizacion->ajustarGanancia(Cotizacion::AJUSTE_MONTO, 22);
        $cotizacion = $this->cotizacion->fresh('detalles');
        $servicio = app(CotizacionPdf::class);

        $lineas = $servicio->lineas($cotizacion);
        $this->assertEqualsWithDelta(132.0, array_sum(array_column($lineas, 'subtotal')), 0.001);
        $this->assertSame('Cambio de fuente', $lineas[0]['descripcion']);
    }

    public function test_el_telefono_se_convierte_al_formato_de_whatsapp(): void
    {
        $s = app(CotizacionPdf::class);

        $this->assertSame('593991234567', $s->telefonoWhatsapp('0991234567'));
        $this->assertSame('593991234567', $s->telefonoWhatsapp('+593 99 123 4567'));
        $this->assertSame('593991234567', $s->telefonoWhatsapp('991234567'));
        $this->assertNull($s->telefonoWhatsapp(''));
        $this->assertNull($s->telefonoWhatsapp(null));
    }

    public function test_el_boton_de_whatsapp_lleva_el_numero_el_mensaje_y_un_enlace_firmado(): void
    {
        $this->actingAs($this->propietario)->get(route('cotizaciones.show', $this->cotizacion->id))
            ->assertOk()
            ->assertSee('Generar PDF')
            ->assertSee('Enviar por WhatsApp')
            ->assertSee('https://wa.me/593991234567?text=', false);

        $enlace = app(CotizacionPdf::class)->enlaceWhatsapp($this->cotizacion);
        $this->assertStringContainsString(rawurlencode($this->cotizacion->numero), $enlace);
        $this->assertStringContainsString(rawurlencode('/c/'.$this->cotizacion->id.'/pdf'), $enlace);
        $this->assertStringContainsString('signature', urldecode($enlace));
    }

    public function test_el_enlace_publico_exige_firma(): void
    {
        $this->get('/c/'.$this->cotizacion->id.'/pdf')->assertForbidden();
        $this->get('/c/'.$this->cotizacion->id.'/pdf?signature=falsa')->assertForbidden();
    }

    public function test_el_pdf_se_descarga_con_el_enlace_firmado_y_desde_el_sistema(): void
    {
        if (! app(CotizacionPdf::class)->disponible()) {
            $this->markTestSkipped('Falta instalar dompdf: composer require dompdf/dompdf');
        }

        $firmada = URL::temporarySignedRoute('cotizaciones.pdf-publico', now()->addDay(), ['id' => $this->cotizacion->id]);
        $respuesta = $this->get($firmada)->assertOk();
        $this->assertSame('application/pdf', $respuesta->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());

        $descarga = $this->actingAs($this->propietario)->get(route('cotizaciones.pdf', $this->cotizacion->id))->assertOk();
        $this->assertStringContainsString('attachment', (string) $descarga->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $descarga->getContent());
    }

    public function test_sin_dompdf_se_avisa_como_instalarlo(): void
    {
        if (app(CotizacionPdf::class)->disponible()) {
            $this->markTestSkipped('dompdf ya está instalado.');
        }

        $this->actingAs($this->propietario)->get(route('cotizaciones.pdf', $this->cotizacion->id))
            ->assertSessionHasErrors('accion');
    }

    public function test_los_datos_del_documento_se_guardan_y_la_vista_los_usa(): void
    {
        $this->actingAs($this->propietario)->put(route('cotizaciones.documento', $this->cotizacion->id), [
            'referencia' => 'Reparación de hidrófonos', 'condiciones' => "1. 50% anticipado\n2. Entrega en 5 días", 'garantia_dias' => 30, 'forma_pago' => 'Transferencia',
        ])->assertSessionHas('exito');

        $datos = app(CotizacionPdf::class)->datos($this->cotizacion->fresh());
        $this->assertSame("1. 50% anticipado\n2. Entrega en 5 días", $datos['condiciones']);

        $html = view('cotizaciones.pdf', $datos)->render();
        $this->assertStringContainsString('Reparación de hidrófonos', $html);
        $this->assertStringContainsString('Garantía:', $html);
        $this->assertStringContainsString('Subtotal 15%:', $html);
        $this->assertStringContainsString('IVA 15%:', $html);
        $this->assertStringContainsString('$125.00', $html);
        $this->assertStringNotContainsString('<tr<', $html);
        $this->assertDoesNotMatchRegularExpression('/<\/(tr|td|table)(?!>)|<(tr|td)(?![\s>])/', $html);
    }

    public function test_sin_condiciones_propias_se_usan_las_de_la_empresa(): void
    {
        $this->actingAs($this->propietario)->put('/empresa', ['nombre' => 'Taller Prueba', 'cotizacion_condiciones' => 'No incluye costos de envío'])->assertSessionHas('exito');

        $datos = app(CotizacionPdf::class)->datos($this->cotizacion->fresh());

        $this->assertSame('No incluye costos de envío', $datos['condiciones']);
    }
}
