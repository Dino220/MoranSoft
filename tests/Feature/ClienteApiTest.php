<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\ClienteToken;
use App\Models\CuentaCliente;
use App\Models\OrdenServicio;
use App\Models\Taller;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClienteApiTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->taller = Taller::factory()->create();
    }

    private function orden(?Cliente $cliente = null, ?Taller $taller = null): OrdenServicio
    {
        $taller ??= $this->taller;
        $cliente ??= Cliente::factory()->create(['taller_id' => $taller->id]);

        return OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'cliente_id' => $cliente->id,
            'recibido_por_usuario_id' => Usuario::factory()->create(['taller_id' => $taller->id])->id,
        ]);
    }

    private function cuenta(?Cliente $cliente = null, string $email = 'ana@example.com'): CuentaCliente
    {
        $cliente ??= Cliente::factory()->create(['taller_id' => $this->taller->id]);

        return CuentaCliente::create(['cliente_id' => $cliente->id, 'email' => $email, 'password' => 'clave-segura-1']);
    }

    private function cabecera(CuentaCliente $cuenta): array
    {
        [, $plano] = ClienteToken::emitir($cuenta);

        return ['Authorization' => 'Bearer '.$plano];
    }

    public function test_el_cliente_crea_su_cuenta_con_el_codigo_de_una_orden(): void
    {
        $orden = $this->orden();

        $respuesta = $this->postJson('/api/cliente/registro', [
            'codigo' => $orden->token_seguimiento,
            'email' => 'Ana@Example.com',
            'password' => 'clave-segura-1',
        ])->assertCreated();

        $cuenta = CuentaCliente::where('cliente_id', $orden->cliente_id)->firstOrFail();
        $this->assertSame('ana@example.com', $cuenta->email);
        $this->assertNotSame('clave-segura-1', $cuenta->password);
        $this->assertDatabaseHas('cliente_tokens', ['token_hash' => hash('sha256', $respuesta->json('token'))]);

        $this->getJson('/api/cliente/me', ['Authorization' => 'Bearer '.$respuesta->json('token')])
            ->assertOk()
            ->assertJsonPath('email', 'ana@example.com');
    }

    public function test_el_registro_se_rechaza_con_codigo_falso_clave_corta_cuenta_repetida_o_correo_en_uso(): void
    {
        $orden = $this->orden();

        $this->postJson('/api/cliente/registro', ['codigo' => 'inventado', 'email' => 'a@example.com', 'password' => 'clave-segura-1'])
            ->assertNotFound();
        $this->postJson('/api/cliente/registro', ['codigo' => $orden->token_seguimiento, 'email' => 'a@example.com', 'password' => 'corta'])
            ->assertStatus(422);

        $this->cuenta(Cliente::find($orden->cliente_id), 'dueno@example.com');
        $this->postJson('/api/cliente/registro', ['codigo' => $orden->token_seguimiento, 'email' => 'otro@example.com', 'password' => 'clave-segura-1'])
            ->assertStatus(422);

        $otra = $this->orden();
        $this->postJson('/api/cliente/registro', ['codigo' => $otra->token_seguimiento, 'email' => 'dueno@example.com', 'password' => 'clave-segura-1'])
            ->assertStatus(422);
    }

    public function test_login_logout_y_bloqueo_por_intentos(): void
    {
        $cuenta = $this->cuenta();

        $token = $this->postJson('/api/cliente/login', ['email' => 'ana@example.com', 'password' => 'clave-segura-1'])
            ->assertOk()->json('token');

        $this->postJson('/api/cliente/logout', [], ['Authorization' => 'Bearer '.$token])->assertOk();
        $this->getJson('/api/cliente/me', ['Authorization' => 'Bearer '.$token])->assertStatus(401);

        for ($i = 0; $i < CuentaCliente::MAX_INTENTOS; $i++) {
            $this->postJson('/api/cliente/login', ['email' => $cuenta->email, 'password' => 'mala'])->assertStatus(401);
        }
        $this->postJson('/api/cliente/login', ['email' => $cuenta->email, 'password' => 'clave-segura-1'])->assertStatus(423);
    }

    public function test_una_cuenta_desactivada_no_entra_ni_con_token_anterior(): void
    {
        $cuenta = $this->cuenta();
        $cabecera = $this->cabecera($cuenta);

        $cuenta->forceFill(['activo' => false])->save();

        $this->getJson('/api/cliente/me', $cabecera)->assertStatus(401);
        $this->postJson('/api/cliente/login', ['email' => $cuenta->email, 'password' => 'clave-segura-1'])->assertStatus(403);
    }

    public function test_sin_token_o_con_token_vencido_no_se_entra(): void
    {
        $cuenta = $this->cuenta();

        $this->getJson('/api/cliente/ordenes')->assertStatus(401);

        [$token, $plano] = ClienteToken::emitir($cuenta);
        $token->forceFill(['expira_at' => now()->subMinute()])->save();
        $this->getJson('/api/cliente/ordenes', ['Authorization' => 'Bearer '.$plano])->assertStatus(401);
    }

    public function test_el_cliente_ve_solo_sus_ordenes(): void
    {
        $cliente = Cliente::factory()->create(['taller_id' => $this->taller->id]);
        $cuenta = $this->cuenta($cliente);
        $primera = $this->orden($cliente);
        $segunda = $this->orden($cliente);
        $ajenaMismoTaller = $this->orden();
        $ajenaOtroTaller = $this->orden(null, Taller::factory()->create());
        $cabecera = $this->cabecera($cuenta);

        $ids = collect($this->getJson('/api/cliente/ordenes', $cabecera)->assertOk()->json('ordenes'))->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$primera->id, $segunda->id], $ids);

        $this->getJson("/api/cliente/ordenes/{$primera->id}", $cabecera)
            ->assertOk()
            ->assertJsonPath('numero', $primera->numero)
            ->assertJsonPath('estado_texto', 'Recibido')
            ->assertJsonMissingPath('tecnico_id')
            ->assertJsonMissingPath('precio_total');
        $this->getJson("/api/cliente/ordenes/{$ajenaMismoTaller->id}", $cabecera)->assertNotFound();
        $this->getJson("/api/cliente/ordenes/{$ajenaOtroTaller->id}", $cabecera)->assertNotFound();
    }
}
