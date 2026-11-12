<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Proveedor;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprasUsuariosWebTest extends TestCase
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

    private function compraEnBorrador(): Compra
    {
        $sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
        $proveedor = Proveedor::create(['taller_id' => $this->taller->id, 'nombre' => 'Importadora Norte']);

        return Compra::create([
            'taller_id' => $this->taller->id,
            'sucursal_id' => $sucursal->id,
            'proveedor_id' => $proveedor->id,
            'usuario_id' => $this->propietario->id,
            'fecha_compra' => now()->toDateString(),
        ]);
    }

    public function test_se_lista_y_se_ve_una_compra(): void
    {
        $compra = $this->compraEnBorrador();

        $this->actingAs($this->propietario)->get('/compras')->assertOk()->assertSee($compra->numero)->assertSee('Importadora Norte');
        $this->actingAs($this->propietario)->get('/compras/'.$compra->id)->assertOk()->assertSee('Recibir compra');
    }

    public function test_una_compra_sin_lineas_no_se_puede_recibir(): void
    {
        $compra = $this->compraEnBorrador();

        $this->actingAs($this->propietario)->post('/compras/'.$compra->id.'/recibir')
            ->assertSessionHasErrors('accion');
        $this->assertSame(Compra::BORRADOR, $compra->fresh()->estado);
    }

    public function test_anular_exige_el_motivo(): void
    {
        $compra = $this->compraEnBorrador();

        $this->actingAs($this->propietario)->post('/compras/'.$compra->id.'/anular', [])->assertSessionHasErrors('motivo');
        $this->actingAs($this->propietario)->post('/compras/'.$compra->id.'/anular', ['motivo' => 'Se pidió por error'])->assertSessionHas('exito');
        $this->assertSame(Compra::ANULADA, $compra->fresh()->estado);
    }

    public function test_el_propietario_desbloquea_una_cuenta(): void
    {
        $bloqueado = Usuario::factory()->create([
            'taller_id' => $this->taller->id,
            'rol_id' => $this->propietario->rol_id,
            'intentos_fallidos' => 5,
            'bloqueado_hasta' => now()->addMinutes(10),
        ]);

        $this->actingAs($this->propietario)->get('/usuarios')->assertOk()->assertSee('Bloqueada');
        $this->actingAs($this->propietario)->post('/usuarios/'.$bloqueado->id.'/desbloquear')->assertSessionHas('exito');
        $this->assertFalse($bloqueado->fresh()->estaBloqueado());
    }

    public function test_no_se_puede_desactivar_la_propia_cuenta(): void
    {
        $this->actingAs($this->propietario)->post('/usuarios/'.$this->propietario->id.'/activo')->assertSessionHasErrors('accion');
        $this->assertTrue((bool) $this->propietario->fresh()->activo);
    }

    public function test_se_activa_y_desactiva_a_otro_usuario(): void
    {
        $otro = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $this->propietario->rol_id]);

        $this->actingAs($this->propietario)->post('/usuarios/'.$otro->id.'/activo')->assertSessionHas('exito');
        $this->assertFalse((bool) $otro->fresh()->activo);
    }
}
