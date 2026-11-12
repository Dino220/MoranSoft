<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\GestionRoles;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministracionUsuariosRolesTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private Sucursal $matriz;

    private Sucursal $sur;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $this->rolId('PROPIETARIO')]);
        $this->matriz = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
        $this->sur = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
    }

    private function rolId(string $nombre): int
    {
        return (int) Rol::query()->where('nombre', $nombre)->whereNull('taller_id')->value('id');
    }

    private function datosUsuario(array $cambios = []): array
    {
        return array_merge([
            'rol_id' => $this->rolId('TECNICO'), 'cedula' => '0912345678', 'nombres' => 'Ana', 'apellidos' => 'Mora',
            'email' => 'ana@taller.test', 'telefono' => '0991112233', 'especialidad' => 'Pantallas', 'costo_hora' => 4.5,
            'password' => 'clave-segura-1', 'sucursales' => [$this->matriz->id, $this->sur->id], 'principal' => $this->sur->id,
        ], $cambios);
    }

    public function test_el_propietario_crea_un_usuario_con_sucursales_y_principal(): void
    {
        $this->actingAs($this->propietario)->post(route('usuarios.store'), $this->datosUsuario())->assertRedirect(route('usuarios.index'));

        $ana = Usuario::where('email', 'ana@taller.test')->firstOrFail();
        $this->assertTrue(Hash::check('clave-segura-1', $ana->password));
        $this->assertSame([$this->matriz->id, $this->sur->id], $ana->sucursales()->orderBy('sucursales.id')->pluck('sucursales.id')->all());
        $this->assertSame($this->sur->id, $ana->sucursales()->wherePivot('es_principal', true)->value('sucursales.id'));
        $this->assertTrue(Auditoria::where('accion', 'ASIGNAR_SUCURSALES')->where('registro_id', $ana->id)->exists());
    }

    public function test_exige_al_menos_una_sucursal_y_rechaza_sucursales_de_otro_taller(): void
    {
        $this->actingAs($this->propietario)->post(route('usuarios.store'), $this->datosUsuario(['sucursales' => []]))
            ->assertSessionHasErrors('sucursales');

        $ajena = Sucursal::factory()->create(['taller_id' => Taller::factory()->create()->id]);
        $this->actingAs($this->propietario)->post(route('usuarios.store'), $this->datosUsuario(['sucursales' => [$ajena->id], 'principal' => $ajena->id]))
            ->assertSessionHasErrors('accion');
    }

    public function test_editar_cambia_datos_rol_sucursales_y_contrasena(): void
    {
        $this->actingAs($this->propietario)->post(route('usuarios.store'), $this->datosUsuario());
        $ana = Usuario::where('email', 'ana@taller.test')->firstOrFail();

        $this->actingAs($this->propietario)->put(route('usuarios.update', $ana->id), [
            'rol_id' => $this->rolId('BODEGUERO'), 'nombres' => 'Ana María', 'apellidos' => 'Mora', 'email' => 'ana@taller.test',
            'sucursales' => [$this->matriz->id], 'principal' => $this->matriz->id, 'password' => 'otra-clave-2',
        ])->assertRedirect(route('usuarios.index'));

        $ana->refresh();
        $this->assertSame('Ana María', $ana->nombres);
        $this->assertSame($this->rolId('BODEGUERO'), $ana->rol_id);
        $this->assertSame([$this->matriz->id], $ana->sucursales()->pluck('sucursales.id')->all());
        $this->assertTrue(Hash::check('otra-clave-2', $ana->password));

        $this->actingAs($this->propietario)->get(route('usuarios.edit', $ana->id))->assertOk()->assertSee('Ana María');
        $this->actingAs($this->propietario)->get(route('usuarios.index'))->assertOk()->assertSee('Nuevo usuario');
    }

    public function test_un_propietario_no_se_puede_degradar_si_es_el_unico(): void
    {
        $otro = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $this->rolId('ADMINISTRADOR')]);
        $this->actingAs($this->propietario)->put(route('usuarios.update', $otro->id), [
            'rol_id' => $this->rolId('PROPIETARIO'), 'nombres' => 'X', 'apellidos' => 'Y', 'email' => $otro->email,
            'sucursales' => [$this->matriz->id],
        ])->assertRedirect(route('usuarios.index'));

        $this->assertSame($this->rolId('PROPIETARIO'), $otro->fresh()->rol_id);
    }

    public function test_se_crea_un_rol_propio_con_permisos_y_queda_en_auditoria(): void
    {
        $this->actingAs($this->propietario)->post(route('roles.store'), [
            'nombre' => 'recepcionista', 'descripcion' => 'Atiende el mostrador', 'permisos' => ['ordenes.crear', 'clientes.gestionar'],
        ])->assertRedirect(route('roles.index'));

        $rol = Rol::where('nombre', 'RECEPCIONISTA')->firstOrFail();
        $this->assertSame($this->taller->id, $rol->taller_id);
        $this->assertFalse((bool) $rol->es_sistema);
        $this->assertEqualsCanonicalizing(['ordenes.crear', 'clientes.gestionar'], $rol->permisos()->pluck('codigo')->all());
        $this->assertTrue(Auditoria::where('accion', 'CREAR_ROL')->where('registro_id', $rol->id)->exists());

        $this->actingAs($this->propietario)->get(route('roles.index'))->assertOk()->assertSee('RECEPCIONISTA');
        $this->actingAs($this->propietario)->get(route('roles.edit', $rol->id))->assertOk()->assertSee('Atiende el mostrador');
    }

    public function test_nadie_puede_dar_un_permiso_que_no_tiene(): void
    {
        $rol = Rol::create(['taller_id' => $this->taller->id, 'nombre' => 'JEFE', 'es_sistema' => false]);
        $rol->permisos()->attach(Permiso::whereIn('codigo', ['roles.gestionar', 'ordenes.crear'])->pluck('id'));
        $jefe = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol->id]);

        $this->expectException(DomainException::class);
        app(GestionRoles::class)->crear($jefe, 'Escalada', null, ['ordenes.crear', 'parametros.editar']);
    }

    public function test_los_roles_del_sistema_no_se_editan_y_un_rol_con_usuarios_no_se_elimina(): void
    {
        $sistema = Rol::where('nombre', 'TECNICO')->whereNull('taller_id')->firstOrFail();
        $this->actingAs($this->propietario)->put(route('roles.update', $sistema->id), ['nombre' => 'Otro', 'permisos' => []])
            ->assertSessionHasErrors('accion');

        $this->actingAs($this->propietario)->post(route('roles.store'), ['nombre' => 'Cajero', 'permisos' => ['pagos.registrar']]);
        $cajero = Rol::where('nombre', 'CAJERO')->firstOrFail();
        Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $cajero->id]);

        $this->actingAs($this->propietario)->delete(route('roles.destroy', $cajero->id))->assertSessionHasErrors('accion');
        $this->assertDatabaseHas('roles', ['id' => $cajero->id]);

        $this->actingAs($this->propietario)->post(route('roles.store'), ['nombre' => 'Vacío', 'permisos' => []]);
        $vacio = Rol::where('nombre', 'VACÍO')->firstOrFail();
        $this->actingAs($this->propietario)->delete(route('roles.destroy', $vacio->id))->assertRedirect(route('roles.index'));
        $this->assertDatabaseMissing('roles', ['id' => $vacio->id]);
    }

    public function test_no_se_repiten_nombres_de_rol(): void
    {
        $this->actingAs($this->propietario)->post(route('roles.store'), ['nombre' => 'tecnico', 'permisos' => []])
            ->assertSessionHasErrors('accion');
    }
}
