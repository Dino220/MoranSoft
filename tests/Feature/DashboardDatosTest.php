<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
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

class DashboardDatosTest extends TestCase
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

    /** Orden entregada que nació de una cotización por $cotizado y se cerró cobrando $final. */
    private function cierre(float $cotizado, float $final): OrdenServicio
    {
        $sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
        $cliente = Cliente::factory()->create(['taller_id' => $this->taller->id]);
        $equipo = Equipo::factory()->create(['taller_id' => $this->taller->id, 'cliente_id' => $cliente->id]);

        $orden = OrdenServicio::factory()->create([
            'taller_id' => $this->taller->id,
            'sucursal_id' => $sucursal->id,
            'cliente_id' => $cliente->id,
            'equipo_id' => $equipo->id,
            'recibido_por_usuario_id' => $this->propietario->id,
        ]);
        $orden->forceFill(['estado' => OrdenServicio::ESTADO_ENTREGADO, 'total' => $final])->saveQuietly();

        $cotizacion = Cotizacion::create([
            'taller_id' => $this->taller->id,
            'sucursal_id' => $sucursal->id,
            'cliente_id' => $cliente->id,
            'equipo_id' => $equipo->id,
        ]);
        $cotizacion->forceFill(['total' => $cotizado, 'estado' => Cotizacion::CONVERTIDA, 'orden_servicio_id' => $orden->id])->saveQuietly();

        return $orden;
    }

    public function test_sin_cierres_el_panel_muestra_el_estado_vacio(): void
    {
        $this->actingAs($this->propietario)->get('/dashboard')
            ->assertOk()->assertSee('Presupuesto vs. cierre real')->assertSee('Aún no hay trabajos cerrados con cotización');
    }

    public function test_el_panel_compara_lo_cotizado_con_lo_cobrado(): void
    {
        $dentro = $this->cierre(100, 90);
        $sobre = $this->cierre(100, 130);

        $this->actingAs($this->propietario)->get('/dashboard')
            ->assertOk()
            ->assertSee($dentro->numero)->assertSee($sobre->numero)
            ->assertSee('Dentro del presupuesto')->assertSee('Sobre lo cotizado')
            ->assertSee('50%')
            ->assertSee('$200.00')
            ->assertSee('$220.00');
    }
}
