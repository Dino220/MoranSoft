<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PermisosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
    }

    private function usuarioConRol(string $rol, array $atributos = []): Usuario
    {
        return Usuario::factory()->create(array_merge([
            'taller_id' => Taller::factory()->create()->id,
            'rol_id' => Rol::query()->where('nombre', $rol)->whereNull('taller_id')->value('id'),
        ], $atributos));
    }

    public function test_cada_rol_tiene_solo_sus_permisos(): void
    {
        $tecnico = $this->usuarioConRol('TECNICO');

        $this->assertTrue($tecnico->tienePermiso('mesa.operar'));
        $this->assertFalse($tecnico->tienePermiso('usuarios.gestionar'));
        $this->assertFalse($tecnico->tienePermiso('inventario.ajustar'));

        $bodeguero = $this->usuarioConRol('BODEGUERO');

        $this->assertTrue($bodeguero->tienePermiso('inventario.ajustar'));
        $this->assertTrue($bodeguero->tienePermiso('compras.registrar'));
        $this->assertFalse($bodeguero->tienePermiso('mesa.operar'));
    }

    public function test_el_propietario_tiene_todos_los_permisos(): void
    {
        $propietario = $this->usuarioConRol(Rol::PROPIETARIO);

        $this->assertTrue($propietario->tienePermiso('usuarios.gestionar'));
        $this->assertTrue($propietario->tienePermiso('reglas.gestionar'));
        // También los que se agreguen después, sin volver a sincronizar el rol.
        $this->assertTrue($propietario->tienePermiso('modulo_nuevo.accion'));
    }

    public function test_una_cuenta_desactivada_no_tiene_permisos(): void
    {
        $propietario = $this->usuarioConRol(Rol::PROPIETARIO, ['activo' => false]);

        $this->assertFalse($propietario->tienePermiso('usuarios.gestionar'));
    }

    public function test_cambiar_de_rol_se_nota_al_olvidar_los_permisos(): void
    {
        $usuario = $this->usuarioConRol('TECNICO');
        $this->assertFalse($usuario->tienePermiso('compras.registrar'));

        $usuario->update(['rol_id' => Rol::query()->where('nombre', 'BODEGUERO')->whereNull('taller_id')->value('id')]);
        $usuario->olvidarPermisos();

        $this->assertTrue($usuario->tienePermiso('compras.registrar'));
    }

    public function test_la_ruta_protegida_deja_pasar_a_quien_tiene_el_permiso(): void
    {
        Route::middleware(['web', 'auth', 'permiso:inventario.ajustar'])->get('/_prueba/ajustes', fn () => 'ok');

        $this->actingAs($this->usuarioConRol('BODEGUERO'))
            ->get('/_prueba/ajustes')
            ->assertOk();
    }

    public function test_la_ruta_protegida_rechaza_y_audita_a_quien_no_lo_tiene(): void
    {
        Route::middleware(['web', 'auth', 'permiso:inventario.ajustar'])->get('/_prueba/ajustes', fn () => 'ok');

        $tecnico = $this->usuarioConRol('TECNICO');

        $this->actingAs($tecnico)
            ->get('/_prueba/ajustes')
            ->assertForbidden();

        $this->assertDatabaseHas('auditorias', [
            'accion' => 'ACCESO_DENEGADO',
            'usuario_id' => $tecnico->id,
        ]);
    }

    public function test_basta_con_uno_de_los_permisos_indicados(): void
    {
        Route::middleware(['web', 'auth', 'permiso:usuarios.gestionar,mesa.operar'])->get('/_prueba/mesa', fn () => 'ok');

        $this->actingAs($this->usuarioConRol('TECNICO'))
            ->get('/_prueba/mesa')
            ->assertOk();
    }

    public function test_sin_sesion_se_pide_iniciar_sesion(): void
    {
        Route::middleware(['web', 'auth', 'permiso:inventario.ajustar'])->get('/_prueba/ajustes', fn () => 'ok');

        $this->get('/_prueba/ajustes')->assertRedirect('/login');
    }

    public function test_los_permisos_funcionan_con_gate(): void
    {
        $this->actingAs($this->usuarioConRol('TECNICO'));

        $this->assertTrue(Gate::allows('mesa.operar'));
        $this->assertFalse(Gate::allows('usuarios.gestionar'));
    }
}
