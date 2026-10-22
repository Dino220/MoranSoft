<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Auditoria;
use App\Models\OrdenServicio;
use App\Models\Rol;
use App\Models\SesionTrabajo;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiMovilTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
    }

    private function usuario(string $rol = 'TECNICO', ?Taller $taller = null, array $extra = []): Usuario
    {
        return Usuario::factory()->create(array_merge([
            'taller_id' => ($taller ?? $this->taller)->id,
            'rol_id' => Rol::query()->where('nombre', $rol)->whereNull('taller_id')->value('id'),
        ], $extra));
    }

    private function cabecera(Usuario $usuario): array
    {
        [, $plano] = ApiToken::emitir($usuario);

        return ['Authorization' => 'Bearer '.$plano];
    }

    private function orden(?Usuario $tecnico = null, ?Taller $taller = null): OrdenServicio
    {
        $orden = OrdenServicio::factory()->create(['taller_id' => ($taller ?? $this->taller)->id]);

        if ($tecnico !== null) {
            $orden->forceFill(['tecnico_id' => $tecnico->id])->save();
        }

        return $orden;
    }

    public function test_login_entrega_un_token_que_sirve_para_consultar_el_perfil(): void
    {
        $usuario = $this->usuario();

        $respuesta = $this->postJson('/api/login', ['email' => $usuario->email, 'password' => 'password', 'dispositivo' => 'Pixel']);

        $respuesta->assertOk()->assertJsonPath('usuario.rol', 'TECNICO');
        $token = $respuesta->json('token');

        $this->assertDatabaseHas('api_tokens', ['usuario_id' => $usuario->id, 'nombre' => 'Pixel', 'token_hash' => hash('sha256', $token)]);
        $this->assertDatabaseMissing('api_tokens', ['token_hash' => $token]);
        $this->assertSame(1, Auditoria::where('accion', 'LOGIN')->where('usuario_id', $usuario->id)->count());

        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$token])
            ->assertOk()
            ->assertJsonPath('email', $usuario->email);
    }

    public function test_credenciales_incorrectas_bloquean_la_cuenta_al_repetirse(): void
    {
        $usuario = $this->usuario();

        for ($i = 0; $i < Usuario::MAX_INTENTOS; $i++) {
            $this->postJson('/api/login', ['email' => $usuario->email, 'password' => 'mala'])->assertStatus(401);
        }

        $this->postJson('/api/login', ['email' => $usuario->email, 'password' => 'password'])->assertStatus(423);
    }

    public function test_una_cuenta_desactivada_no_inicia_sesion(): void
    {
        $usuario = $this->usuario('TECNICO', null, ['activo' => false]);

        $this->postJson('/api/login', ['email' => $usuario->email, 'password' => 'password'])->assertStatus(403);
    }

    public function test_sin_token_o_con_token_invalido_revocado_o_vencido_no_se_entra(): void
    {
        $usuario = $this->usuario();

        $this->getJson('/api/me')->assertStatus(401);
        $this->getJson('/api/me', ['Authorization' => 'Bearer inventado'])->assertStatus(401);

        [$revocado, $plano] = ApiToken::emitir($usuario);
        $revocado->revocar();
        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$plano])->assertStatus(401);

        [$vencido, $plano2] = ApiToken::emitir($usuario);
        $vencido->forceFill(['expira_at' => now()->subMinute()])->save();
        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$plano2])->assertStatus(401);
    }

    public function test_cerrar_sesion_revoca_el_token(): void
    {
        $cabecera = $this->cabecera($this->usuario());

        $this->postJson('/api/logout', [], $cabecera)->assertOk();
        $this->getJson('/api/me', $cabecera)->assertStatus(401);
    }

    public function test_si_la_cuenta_se_desactiva_el_token_deja_de_servir(): void
    {
        $usuario = $this->usuario();
        $cabecera = $this->cabecera($usuario);

        $usuario->forceFill(['activo' => false])->save();

        $this->getJson('/api/me', $cabecera)->assertStatus(401);
    }

    public function test_el_tecnico_solo_ve_sus_ordenes_asignadas(): void
    {
        $tecnico = $this->usuario();
        $suya = $this->orden($tecnico);
        $this->orden();
        $this->orden($this->usuario('TECNICO'));

        $respuesta = $this->getJson('/api/ordenes', $this->cabecera($tecnico))->assertOk();

        $this->assertSame([$suya->id], collect($respuesta->json('ordenes'))->pluck('id')->all());
    }

    public function test_el_administrador_ve_las_ordenes_de_su_taller_y_no_las_de_otro(): void
    {
        $admin = $this->usuario('ADMINISTRADOR');
        $propia = $this->orden();
        $ajena = $this->orden(null, Taller::factory()->create());

        $ids = collect($this->getJson('/api/ordenes', $this->cabecera($admin))->assertOk()->json('ordenes'))->pluck('id');

        $this->assertTrue($ids->contains($propia->id));
        $this->assertFalse($ids->contains($ajena->id));

        $this->getJson("/api/ordenes/{$ajena->id}", $this->cabecera($admin))->assertNotFound();
    }

    public function test_el_tecnico_no_ve_el_detalle_de_una_orden_ajena(): void
    {
        $tecnico = $this->usuario();
        $suya = $this->orden($tecnico);
        $otra = $this->orden($this->usuario('TECNICO'));

        $this->getJson("/api/ordenes/{$suya->id}", $this->cabecera($tecnico))
            ->assertOk()
            ->assertJsonPath('numero', $suya->numero);
        $this->getJson("/api/ordenes/{$otra->id}", $this->cabecera($tecnico))->assertNotFound();
    }

    public function test_cambia_el_estado_respetando_las_transiciones(): void
    {
        $tecnico = $this->usuario();
        $orden = $this->orden($tecnico);
        $cabecera = $this->cabecera($tecnico);

        $this->postJson("/api/ordenes/{$orden->id}/estado", ['estado' => OrdenServicio::ESTADO_EN_DIAGNOSTICO], $cabecera)
            ->assertOk()
            ->assertJsonPath('estado', OrdenServicio::ESTADO_EN_DIAGNOSTICO);

        $this->postJson("/api/ordenes/{$orden->id}/estado", ['estado' => OrdenServicio::ESTADO_ENTREGADO], $cabecera)
            ->assertStatus(422);

        $this->postJson("/api/ordenes/{$orden->id}/estado", ['estado' => 'INVENTADO'], $cabecera)
            ->assertStatus(422);
    }

    public function test_notas_y_sesiones_de_trabajo_desde_el_movil(): void
    {
        $tecnico = $this->usuario();
        $orden = $this->orden($tecnico);
        $orden->forceFill(['estado' => OrdenServicio::ESTADO_EN_DIAGNOSTICO])->save();
        $cabecera = $this->cabecera($tecnico);

        $this->postJson("/api/ordenes/{$orden->id}/notas", ['texto' => 'Fuente en corto'], $cabecera)
            ->assertCreated()
            ->assertJsonPath('tipo', 'tecnica');
        $this->postJson("/api/ordenes/{$orden->id}/notas", ['texto' => ''], $cabecera)->assertStatus(422);

        $this->postJson("/api/ordenes/{$orden->id}/sesion/iniciar", [], $cabecera)->assertCreated();
        $this->postJson("/api/ordenes/{$orden->id}/sesion/iniciar", [], $cabecera)->assertStatus(422);

        $this->postJson('/api/sesion/finalizar', [], $cabecera)->assertOk();
        $this->postJson('/api/sesion/finalizar', [], $cabecera)->assertStatus(422);

        $this->assertNull(SesionTrabajo::abiertaDe($tecnico));
        $this->getJson("/api/ordenes/{$orden->id}", $cabecera)->assertJsonPath('notas.0.texto', 'Fuente en corto');
    }

    public function test_sin_permiso_no_se_opera_y_queda_auditado(): void
    {
        $bodeguero = $this->usuario('BODEGUERO');
        $orden = $this->orden();
        $orden->forceFill(['tecnico_id' => $bodeguero->id])->save();

        $this->postJson("/api/ordenes/{$orden->id}/notas", ['texto' => 'hola'], $this->cabecera($bodeguero))->assertForbidden();

        $this->assertSame(1, Auditoria::where('accion', 'ACCESO_DENEGADO')->where('usuario_id', $bodeguero->id)->count());
    }
}
