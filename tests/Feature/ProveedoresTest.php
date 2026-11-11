<?php

namespace Tests\Feature;

use App\Models\Proveedor;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProveedoresTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private Sucursal $sucursal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);
        $this->sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
    }

    public function test_se_crea_un_proveedor_asignado_a_una_sucursal_con_sus_condiciones(): void
    {
        $this->actingAs($this->propietario)->post(route('proveedores.store'), [
            'nombre' => 'Electrónica Norte', 'ruc' => '0991234567001', 'telefono' => '042345678',
            'sucursales' => [$this->sucursal->id => ['activa' => 1, 'plazo_entrega_dias' => 3, 'condiciones_pago' => 'Contado', 'es_principal' => 1]],
        ])->assertRedirect(route('proveedores.index'));

        $proveedor = Proveedor::withoutGlobalScopes()->where('nombre', 'Electrónica Norte')->firstOrFail();
        $this->assertTrue((bool) $proveedor->activo);
        $this->assertSame($this->taller->id, $proveedor->taller_id);
        $this->assertSame($proveedor->id, Proveedor::principalDe($this->sucursal)?->id);
        $this->assertSame(3, (int) $proveedor->sucursales()->first()->pivot->plazo_entrega_dias);
    }

    public function test_no_acepta_nombre_repetido_ni_ruc_invalido(): void
    {
        Proveedor::create(['taller_id' => $this->taller->id, 'nombre' => 'Repetido', 'activo' => true]);

        $this->actingAs($this->propietario)->post(route('proveedores.store'), ['nombre' => 'Repetido'])
            ->assertSessionHasErrors('nombre');
        $this->actingAs($this->propietario)->post(route('proveedores.store'), ['nombre' => 'Otro', 'ruc' => '123'])
            ->assertSessionHasErrors('ruc');
    }

    public function test_al_editar_se_puede_quitar_de_una_sucursal_y_desactivar(): void
    {
        $proveedor = Proveedor::create(['taller_id' => $this->taller->id, 'nombre' => 'Proveedor Uno', 'activo' => true]);
        $proveedor->asignarASucursal($this->sucursal, 'Contado', 2, true);

        $this->actingAs($this->propietario)->put(route('proveedores.update', $proveedor->id), ['nombre' => 'Proveedor Uno'])
            ->assertRedirect(route('proveedores.index'));
        $this->assertSame(0, $proveedor->sucursales()->count());

        $this->actingAs($this->propietario)->post(route('proveedores.activo', $proveedor->id))->assertSessionHas('exito');
        $this->assertFalse((bool) $proveedor->fresh()->activo);
    }

    public function test_el_listado_muestra_los_proveedores_y_filtra(): void
    {
        Proveedor::create(['taller_id' => $this->taller->id, 'nombre' => 'Pantallas Guayas', 'activo' => true]);
        Proveedor::create(['taller_id' => $this->taller->id, 'nombre' => 'Cables del Sur', 'activo' => true]);

        $this->actingAs($this->propietario)->get(route('proveedores.index', ['q' => 'Guayas']))
            ->assertOk()->assertSee('Pantallas Guayas')->assertDontSee('Cables del Sur');
    }

    public function test_un_tecnico_no_puede_administrar_proveedores(): void
    {
        $rol = (int) Rol::query()->where('nombre', Rol::TECNICO)->whereNull('taller_id')->value('id');
        $tecnico = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);

        $this->actingAs($tecnico)->get(route('proveedores.index'))->assertForbidden();
    }
}
