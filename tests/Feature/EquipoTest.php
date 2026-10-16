<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Marca;
use App\Models\Taller;
use App\Models\Usuario;
use App\Support\TallerActual;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipoTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TallerActual::limpiar();

        parent::tearDown();
    }

    public function test_serial_number_is_unique_within_a_workshop(): void
    {
        $taller = Taller::factory()->create();
        $cliente = Cliente::factory()->create(['taller_id' => $taller->id]);
        Equipo::factory()->create(['taller_id' => $taller->id, 'cliente_id' => $cliente->id, 'serie' => 'ABC123']);

        $this->expectException(QueryException::class);
        Equipo::factory()->create(['taller_id' => $taller->id, 'cliente_id' => $cliente->id, 'serie' => 'ABC123']);
    }

    public function test_user_sees_global_brands_and_own_brands_only(): void
    {
        $tallerA = Taller::factory()->create();
        $tallerB = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $tallerA->id]);

        $global = Marca::factory()->create(['taller_id' => null]);
        $propia = Marca::factory()->create(['taller_id' => $tallerA->id]);
        $ajena = Marca::factory()->create(['taller_id' => $tallerB->id]);

        $this->actingAs($usuario);
        TallerActual::establecer($usuario->taller_id);
        $ids = Marca::query()->pluck('id')->all();

        $this->assertContains($global->id, $ids);
        $this->assertContains($propia->id, $ids);
        $this->assertNotContains($ajena->id, $ids);
    }

    public function test_equipment_creation_is_audited(): void
    {
        $taller = Taller::factory()->create();
        $cliente = Cliente::factory()->create(['taller_id' => $taller->id]);
        $equipo = Equipo::factory()->create(['taller_id' => $taller->id, 'cliente_id' => $cliente->id, 'color' => 'Negro']);

        $this->assertDatabaseHas('auditorias', [
            'accion' => 'CREAR',
            'tabla' => 'equipos',
            'registro_id' => $equipo->id,
            'campo' => 'color',
            'valor_nuevo' => 'Negro',
        ]);
    }
}
