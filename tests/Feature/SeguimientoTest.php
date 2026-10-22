<?php

namespace Tests\Feature;

use App\Models\OrdenServicio;
use App\Models\Taller;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SeguimientoTest extends TestCase
{
    use RefreshDatabase;

    private function orden(): OrdenServicio
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);

        return OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'recibido_por_usuario_id' => $usuario->id,
        ]);
    }

    public function test_cada_orden_recibe_un_codigo_de_seguimiento_unico(): void
    {
        $a = $this->orden();
        $b = $this->orden();

        $this->assertTrue(Str::isUuid($a->token_seguimiento));
        $this->assertNotSame($a->token_seguimiento, $b->token_seguimiento);
    }

    public function test_el_cliente_consulta_su_orden_sin_iniciar_sesion(): void
    {
        $orden = $this->orden();

        $this->getJson('/seguimiento/'.$orden->token_seguimiento)
            ->assertOk()
            ->assertJsonPath('numero', $orden->numero)
            ->assertJsonPath('estado', 'RECIBIDO')
            ->assertJsonPath('estado_texto', 'Recibido')
            ->assertJsonCount(1, 'historial');
    }

    public function test_el_historial_crece_con_los_cambios_de_estado(): void
    {
        $orden = $this->orden();
        $usuario = Usuario::factory()->create(['taller_id' => $orden->taller_id]);
        $orden->cambiarEstado(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $usuario, 'Comentario interno');

        $this->getJson('/seguimiento/'.$orden->token_seguimiento)
            ->assertOk()
            ->assertJsonPath('estado_texto', 'En diagnóstico')
            ->assertJsonCount(2, 'historial');
    }

    public function test_no_muestra_datos_internos(): void
    {
        $orden = $this->orden();
        $usuario = Usuario::factory()->create(['taller_id' => $orden->taller_id]);
        $orden->cambiarEstado(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $usuario, 'Comentario interno');

        $respuesta = $this->getJson('/seguimiento/'.$orden->token_seguimiento)->assertOk();

        $respuesta->assertJsonMissingPath('total')
            ->assertJsonMissingPath('saldo')
            ->assertJsonMissingPath('tecnico_id')
            ->assertJsonMissingPath('historial.0.comentario')
            ->assertJsonMissingPath('historial.0.usuario_id');
        $this->assertStringNotContainsString('Comentario interno', $respuesta->getContent());
    }

    public function test_un_codigo_inexistente_devuelve_404(): void
    {
        $this->getJson('/seguimiento/'.Str::uuid())->assertNotFound();
    }
}
