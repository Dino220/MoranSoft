<?php

namespace Tests\Feature;

use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Support\TallerActual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlcanceTallerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TallerActual::limpiar();

        parent::tearDown();
    }

    public function test_user_only_sees_branches_of_their_own_workshop(): void
    {
        $tallerA = Taller::factory()->create();
        $tallerB = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $tallerA->id]);

        $propia = Sucursal::factory()->create(['taller_id' => $tallerA->id]);
        $ajena = Sucursal::factory()->create(['taller_id' => $tallerB->id]);

        $this->actingAs($usuario);
        TallerActual::establecer($usuario->taller_id);
        $ids = Sucursal::query()->pluck('id')->all();

        $this->assertContains($propia->id, $ids);
        $this->assertNotContains($ajena->id, $ids);
    }

    public function test_new_branch_gets_the_workshop_of_the_logged_user(): void
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);

        $this->actingAs($usuario);
        TallerActual::establecer($usuario->taller_id);
        $sucursal = Sucursal::create([
            'codigo' => 'NUE',
            'nombre' => 'Nueva',
            'direccion' => 'Guayaquil',
        ]);

        $this->assertSame($taller->id, $sucursal->taller_id);
    }
}
