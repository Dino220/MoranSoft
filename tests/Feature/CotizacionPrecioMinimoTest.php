<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\CotizacionDetalle;
use App\Models\Equipo;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\ParametrosTaller;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CotizacionPrecioMinimoTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Sucursal $sucursal;

    private Cliente $cliente;

    private Usuario $propietario;

    private Usuario $tecnico;

    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);

        $this->taller = Taller::factory()->create();
        $this->sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
        $this->cliente = Cliente::factory()->create(['taller_id' => $this->taller->id]);

        $rolPropietario = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $rolOtro = (int) Rol::query()->where('nombre', '!=', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');

        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolPropietario]);
        $this->tecnico = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolOtro]);

        // Costo del servicio: 2 h × $10 = $20 (sin insumos).
        $this->servicio = Servicio::create([
            'taller_id' => $this->taller->id,
            'codigo' => 'SRV-PANTALLA',
            'nombre' => 'Cambio de panel',
            'horas_estandar' => 2,
            'tarifa_hora' => 10,
            'margen_porcentaje' => 30,
        ]);
    }

    /** Cotización en borrador con una línea de servicio al precio indicado. */
    private function cotizacion(float $precio): Cotizacion
    {
        $cotizacion = Cotizacion::create([
            'taller_id' => $this->taller->id,
            'sucursal_id' => $this->sucursal->id,
            'cliente_id' => $this->cliente->id,
            'equipo_id' => Equipo::factory()->create([
                'taller_id' => $this->taller->id,
                'cliente_id' => $this->cliente->id,
            ])->id,
        ]);

        CotizacionDetalle::create([
            'taller_id' => $this->taller->id,
            'cotizacion_id' => $cotizacion->id,
            'servicio_id' => $this->servicio->id,
            'tipo' => 'mano_obra',
            'descripcion' => 'Cambio de panel',
            'cantidad' => 1,
            'precio_unitario' => $precio,
            'descuento' => 0,
            'iva_porcentaje' => 15,
        ]);

        return $cotizacion->fresh();
    }

    public function test_price_below_service_cost_requires_authorization(): void
    {
        $cotizacion = $this->cotizacion(15);

        $this->assertSame(20.0, (float) $cotizacion->precio_minimo);
        $this->assertTrue((bool) $cotizacion->requiere_autorizacion);

        $this->expectException(DomainException::class);
        $cotizacion->emitir();
    }

    public function test_price_at_or_above_cost_can_be_issued_without_authorization(): void
    {
        $cotizacion = $this->cotizacion(20);

        $this->assertFalse((bool) $cotizacion->requiere_autorizacion);

        $cotizacion->emitir();

        $this->assertSame(Cotizacion::ENVIADA, $cotizacion->fresh()->estado);
    }

    public function test_owner_authorization_allows_issuing_the_quote(): void
    {
        $cotizacion = $this->cotizacion(15);

        $cotizacion->autorizarPrecioBajo($this->propietario);
        $cotizacion->fresh()->emitir();

        $this->assertSame(Cotizacion::ENVIADA, $cotizacion->fresh()->estado);
        $this->assertSame($this->propietario->id, $cotizacion->fresh()->autorizada_por_usuario_id);
    }

    public function test_only_the_owner_can_authorize_a_low_price(): void
    {
        $cotizacion = $this->cotizacion(15);

        $this->expectException(DomainException::class);
        $cotizacion->autorizarPrecioBajo($this->tecnico);
    }

    public function test_changing_the_price_after_authorization_requires_a_new_one(): void
    {
        $cotizacion = $this->cotizacion(15);
        $cotizacion->autorizarPrecioBajo($this->propietario);

        CotizacionDetalle::where('cotizacion_id', $cotizacion->id)->firstOrFail()->update(['precio_unitario' => 16]);

        $fresca = $cotizacion->fresh();

        $this->assertNull($fresca->autorizada_por_usuario_id);
        $this->assertTrue((bool) $fresca->requiere_autorizacion);

        $this->expectException(DomainException::class);
        $fresca->emitir();
    }

    public function test_minimum_margin_parameter_raises_the_floor(): void
    {
        (new ParametrosTaller)->establecer($this->taller, 'margen_minimo_porcentaje', 10, $this->propietario);

        $cotizacion = $this->cotizacion(21);

        $this->assertSame(22.0, (float) $cotizacion->precio_minimo);
        $this->assertTrue((bool) $cotizacion->requiere_autorizacion);
    }
}
