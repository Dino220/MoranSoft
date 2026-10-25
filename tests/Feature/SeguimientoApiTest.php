<?php

namespace Tests\Feature;

use App\Models\OrdenServicio;
use App\Models\Taller;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeguimientoApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_app_del_cliente_consulta_su_orden_por_la_ruta_api(): void
    {
        $taller = Taller::factory()->create();
        $orden = OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'recibido_por_usuario_id' => Usuario::factory()->create(['taller_id' => $taller->id])->id,
        ]);

        $this->getJson('/api/seguimiento/'.$orden->token_seguimiento)
            ->assertOk()
            ->assertJsonPath('numero', $orden->numero)
            ->assertJsonPath('estado_texto', 'Recibido')
            ->assertJsonMissingPath('tecnico_id');

        $this->getJson('/api/seguimiento/codigo-inexistente')->assertNotFound();
    }
}
