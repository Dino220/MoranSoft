<?php

namespace Tests\Feature\Auth;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class UsuarioInactivoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_inactive_account_cannot_log_in_even_with_correct_password(): void
    {
        $usuario = Usuario::factory()->create(['activo' => false]);

        $response = $this->post('/login', [
            'email' => $usuario->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_account_does_not_increase_failed_attempts(): void
    {
        $usuario = Usuario::factory()->create(['activo' => false]);

        $this->post('/login', [
            'email' => $usuario->email,
            'password' => 'password',
        ]);

        $this->assertSame(0, $usuario->fresh()->intentos_fallidos);
    }

    public function test_active_account_can_log_in(): void
    {
        $usuario = Usuario::factory()->create(['activo' => true]);

        $this->post('/login', [
            'email' => $usuario->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($usuario);
    }
}
