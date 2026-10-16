<?php

namespace Tests\Feature\Auth;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditoriaAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_login_is_recorded(): void
    {
        $usuario = Usuario::factory()->create();

        $this->post('/login', [
            'email' => $usuario->email,
            'password' => 'password',
        ]);

        $this->assertDatabaseHas('auditorias', [
            'usuario_id' => $usuario->id,
            'tabla' => 'usuarios',
            'registro_id' => $usuario->id,
            'accion' => 'LOGIN',
        ]);
    }

    public function test_logout_is_recorded(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)->post('/logout');

        $this->assertDatabaseHas('auditorias', [
            'usuario_id' => $usuario->id,
            'registro_id' => $usuario->id,
            'accion' => 'LOGOUT',
        ]);
    }
}
