<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Taller;
use App\Models\Usuario;
use App\Support\TallerActual;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClienteTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TallerActual::limpiar();

        parent::tearDown();
    }

    public function test_identificacion_is_unique_within_a_workshop(): void
    {
        $taller = Taller::factory()->create();
        Cliente::factory()->create(['taller_id' => $taller->id, 'identificacion' => '0912345678']);

        $this->expectException(QueryException::class);
        Cliente::factory()->create(['taller_id' => $taller->id, 'identificacion' => '0912345678']);
    }

    public function test_same_identificacion_is_allowed_in_different_workshops(): void
    {
        $tallerA = Taller::factory()->create();
        $tallerB = Taller::factory()->create();

        Cliente::factory()->create(['taller_id' => $tallerA->id, 'identificacion' => '0912345678']);
        $otro = Cliente::factory()->create(['taller_id' => $tallerB->id, 'identificacion' => '0912345678']);

        $this->assertNotNull($otro->id);
    }

    public function test_user_only_sees_clients_of_their_workshop(): void
    {
        $tallerA = Taller::factory()->create();
        $tallerB = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $tallerA->id]);

        $propio = Cliente::factory()->create(['taller_id' => $tallerA->id]);
        $ajeno = Cliente::factory()->create(['taller_id' => $tallerB->id]);

        $this->actingAs($usuario);
        TallerActual::establecer($usuario->taller_id);
        $ids = Cliente::query()->pluck('id')->all();

        $this->assertContains($propio->id, $ids);
        $this->assertNotContains($ajeno->id, $ids);
    }

    public function test_client_creation_is_audited(): void
    {
        $taller = Taller::factory()->create();
        $cliente = Cliente::factory()->create(['taller_id' => $taller->id, 'nombres' => 'Ana']);

        $this->assertDatabaseHas('auditorias', [
            'accion' => 'CREAR',
            'tabla' => 'clientes',
            'registro_id' => $cliente->id,
            'campo' => 'nombres',
            'valor_nuevo' => 'Ana',
        ]);
    }
}
