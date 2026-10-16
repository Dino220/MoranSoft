<?php

namespace Tests\Feature\Auth;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LoginLockoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function intentarLogin(Usuario $usuario, string $password)
    {
        return $this->post('/login', [
            'email' => $usuario->email,
            'password' => $password,
        ]);
    }

    private function bloquear(Usuario $usuario): void
    {
        for ($i = 0; $i < Usuario::MAX_INTENTOS; $i++) {
            $this->intentarLogin($usuario, 'incorrecta');
        }

        Cache::flush();
    }

    public function test_account_is_locked_after_five_failed_attempts(): void
    {
        $usuario = Usuario::factory()->create();

        $this->bloquear($usuario);

        $usuario->refresh();
        $this->assertTrue($usuario->estaBloqueado());
        $this->assertSame(0, $usuario->intentos_fallidos);
    }

    public function test_locked_account_rejects_correct_password(): void
    {
        $usuario = Usuario::factory()->create();

        $this->bloquear($usuario);

        $response = $this->intentarLogin($usuario, 'password');

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_account_unlocks_automatically_after_fifteen_minutes(): void
    {
        $usuario = Usuario::factory()->create();

        $this->bloquear($usuario);
        $this->travel(16)->minutes();

        $response = $this->intentarLogin($usuario, 'password');

        $response->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_owner_can_unlock_account_before_timeout(): void
    {
        $usuario = Usuario::factory()->create();

        $this->bloquear($usuario);
        $usuario->desbloquear();

        $response = $this->intentarLogin($usuario, 'password');

        $response->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_successful_login_resets_failed_attempts(): void
    {
        $usuario = Usuario::factory()->create();

        $this->intentarLogin($usuario, 'incorrecta');
        $this->intentarLogin($usuario, 'incorrecta');
        Cache::flush();

        $this->intentarLogin($usuario, 'password');

        $usuario->refresh();
        $this->assertSame(0, $usuario->intentos_fallidos);
        $this->assertNotNull($usuario->ultimo_acceso);
    }
}
