<?php

namespace Tests\Feature;

use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\GestionUsuarios;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GestionUsuariosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
    }

    private function rolId(string $nombre): int
    {
        return (int) Rol::query()->where('nombre', $nombre)->whereNull('taller_id')->value('id');
    }

    private function usuario(Taller $taller, string $rol, array $atributos = []): Usuario
    {
        return Usuario::factory()->create(array_merge([
            'taller_id' => $taller->id,
            'rol_id' => $this->rolId($rol),
        ], $atributos));
    }

    /**
     * Usuario con permiso para gestionar usuarios, pero que no es propietario.
     */
    private function gerente(Taller $taller): Usuario
    {
        $rol = Rol::create(['taller_id' => $taller->id, 'nombre' => 'GERENTE', 'es_sistema' => false]);
        $rol->permisos()->attach(Permiso::query()->where('codigo', 'usuarios.gestionar')->value('id'));

        return Usuario::factory()->create(['taller_id' => $taller->id, 'rol_id' => $rol->id]);
    }

    private function datos(Taller $taller, array $cambios = []): array
    {
        return array_merge([
            'rol_id' => $this->rolId('TECNICO'),
            'cedula' => '0912345678',
            'nombres' => 'Ana',
            'apellidos' => 'Mora',
            'email' => 'ana@taller.test',
            'password' => 'Cambiar123!',
            'especialidad' => 'Fuentes',
            'costo_hora' => 8,
        ], $cambios);
    }

    public function test_el_propietario_crea_usuarios_en_su_taller(): void
    {
        $taller = Taller::factory()->create();
        $propietario = $this->usuario($taller, Rol::PROPIETARIO);

        $nuevo = (new GestionUsuarios)->crear($propietario, $this->datos($taller));

        $this->assertSame($taller->id, $nuevo->taller_id);
        $this->assertTrue($nuevo->activo);
        $this->assertTrue(Hash::check('Cambiar123!', $nuevo->password));
        $this->assertDatabaseHas('auditorias', [
            'accion' => 'CREAR_USUARIO',
            'registro_id' => $nuevo->id,
            'usuario_id' => $propietario->id,
        ]);
    }

    public function test_sin_el_permiso_no_se_gestionan_usuarios(): void
    {
        $taller = Taller::factory()->create();
        $tecnico = $this->usuario($taller, 'TECNICO');

        $this->expectException(AuthorizationException::class);
        (new GestionUsuarios)->crear($tecnico, $this->datos($taller));
    }

    public function test_solo_un_propietario_asigna_el_rol_de_propietario(): void
    {
        $taller = Taller::factory()->create();
        $gerente = $this->gerente($taller);

        $this->expectException(DomainException::class);
        (new GestionUsuarios)->crear($gerente, $this->datos($taller, ['rol_id' => $this->rolId(Rol::PROPIETARIO)]));
    }

    public function test_no_se_repiten_correo_ni_cedula(): void
    {
        $taller = Taller::factory()->create();
        $propietario = $this->usuario($taller, Rol::PROPIETARIO);
        $servicio = new GestionUsuarios;
        $servicio->crear($propietario, $this->datos($taller));

        foreach ([
            $this->datos($taller, ['cedula' => '0999999999']),
            $this->datos($taller, ['email' => 'otra@taller.test']),
        ] as $repetido) {
            try {
                $servicio->crear($propietario, $repetido);
                $this->fail('Se esperaba una DomainException por dato repetido.');
            } catch (DomainException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_desactivar_exige_motivo_y_protege_al_ultimo_propietario(): void
    {
        $taller = Taller::factory()->create();
        $propietario = $this->usuario($taller, Rol::PROPIETARIO);
        $gerente = $this->gerente($taller);
        $tecnico = $this->usuario($taller, 'TECNICO');
        $servicio = new GestionUsuarios;

        // Sin motivo
        try {
            $servicio->desactivar($propietario, $tecnico, ' ');
            $this->fail('Se esperaba error por falta de motivo.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        // A sí mismo
        try {
            $servicio->desactivar($propietario, $propietario, 'Prueba');
            $this->fail('Se esperaba error al desactivarse a sí mismo.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        // Al último propietario activo
        try {
            $servicio->desactivar($gerente, $propietario, 'Prueba');
            $this->fail('Se esperaba error al desactivar al último propietario.');
        } catch (DomainException) {
            $this->assertTrue($propietario->fresh()->activo);
        }

        $servicio->desactivar($propietario, $tecnico, 'Ya no trabaja aquí');

        $this->assertFalse($tecnico->fresh()->activo);
        $this->assertDatabaseHas('auditorias', [
            'accion' => 'DESACTIVAR_USUARIO',
            'registro_id' => $tecnico->id,
            'usuario_id' => $propietario->id,
            'motivo' => 'Ya no trabaja aquí',
        ]);

        $servicio->reactivar($propietario, $tecnico);
        $this->assertTrue($tecnico->fresh()->activo);
    }

    public function test_cambiar_rol_actualiza_permisos_y_no_deja_sin_propietario(): void
    {
        $taller = Taller::factory()->create();
        $propietario = $this->usuario($taller, Rol::PROPIETARIO);
        $tecnico = $this->usuario($taller, 'TECNICO');
        $servicio = new GestionUsuarios;

        $this->assertFalse($tecnico->tienePermiso('compras.registrar'));

        $servicio->cambiarRol($propietario, $tecnico, $this->rolId('BODEGUERO'));

        $this->assertTrue($tecnico->tienePermiso('compras.registrar'));
        $this->assertDatabaseHas('auditorias', ['accion' => 'CAMBIAR_ROL', 'registro_id' => $tecnico->id]);

        // Su propio rol no se cambia.
        $this->expectException(DomainException::class);
        $servicio->cambiarRol($propietario, $propietario, $this->rolId('TECNICO'));
    }

    public function test_no_se_degrada_al_unico_propietario(): void
    {
        $taller = Taller::factory()->create();
        $propietario = $this->usuario($taller, Rol::PROPIETARIO);
        $gerente = $this->gerente($taller);

        $this->expectException(DomainException::class);
        (new GestionUsuarios)->cambiarRol($gerente, $propietario, $this->rolId('TECNICO'));
    }

    public function test_el_propietario_desbloquea_una_cuenta(): void
    {
        $taller = Taller::factory()->create();
        $propietario = $this->usuario($taller, Rol::PROPIETARIO);
        $bloqueado = $this->usuario($taller, 'TECNICO', ['bloqueado_hasta' => now()->addMinutes(10)]);

        $this->assertTrue($bloqueado->estaBloqueado());

        (new GestionUsuarios)->desbloquear($propietario, $bloqueado);

        $this->assertFalse($bloqueado->fresh()->estaBloqueado());
        $this->assertDatabaseHas('auditorias', [
            'accion' => 'DESBLOQUEAR_CUENTA',
            'registro_id' => $bloqueado->id,
            'usuario_id' => $propietario->id,
        ]);
    }

    public function test_no_se_gestionan_usuarios_de_otro_taller(): void
    {
        $propietario = $this->usuario(Taller::factory()->create(), Rol::PROPIETARIO);
        $ajeno = $this->usuario(Taller::factory()->create(), 'TECNICO', ['bloqueado_hasta' => now()->addMinutes(10)]);

        $this->expectException(DomainException::class);
        (new GestionUsuarios)->desbloquear($propietario, $ajeno);
    }

    public function test_una_cuenta_desactivada_pierde_la_sesion_abierta(): void
    {
        $taller = Taller::factory()->create();
        $usuario = $this->usuario($taller, 'TECNICO');

        $this->actingAs($usuario)->get('/dashboard')->assertOk();

        $usuario->update(['activo' => false]);

        $this->actingAs($usuario)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }
}
