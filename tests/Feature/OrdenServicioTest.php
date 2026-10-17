<?php

namespace Tests\Feature;

use App\Models\OrdenServicio;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Support\TallerActual;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrdenServicioTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TallerActual::limpiar();

        parent::tearDown();
    }

    private function crearOrden(Taller $taller, ?Sucursal $sucursal = null, array $extra = []): OrdenServicio
    {
        $sucursal ??= Sucursal::factory()->create(['taller_id' => $taller->id, 'codigo' => 'MAT']);

        return OrdenServicio::factory()->create(array_merge([
            'taller_id' => $taller->id,
            'sucursal_id' => $sucursal->id,
        ], $extra));
    }

    public function test_order_number_is_consecutive_per_branch(): void
    {
        $taller = Taller::factory()->create();
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id, 'codigo' => 'MAT']);

        $primera = $this->crearOrden($taller, $sucursal);
        $segunda = $this->crearOrden($taller, $sucursal);

        $this->assertSame('OS-MAT-000001', $primera->numero);
        $this->assertSame('OS-MAT-000002', $segunda->numero);
    }

    public function test_new_order_starts_as_received_with_history(): void
    {
        $taller = Taller::factory()->create();
        $orden = $this->crearOrden($taller);

        $this->assertSame(OrdenServicio::ESTADO_RECIBIDO, $orden->estado);
        $this->assertCount(1, $orden->historial);
    }

    public function test_valid_state_change_is_recorded_in_history(): void
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $orden = $this->crearOrden($taller);

        $orden->cambiarEstado(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $usuario, 'Técnico asignado');

        $this->assertSame(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $orden->fresh()->estado);
        $this->assertCount(2, $orden->fresh()->historial);
        $this->assertSame('Técnico asignado', $orden->fresh()->historial->last()->comentario);
    }

    public function test_invalid_state_change_is_rejected(): void
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $orden = $this->crearOrden($taller);

        $this->expectException(DomainException::class);
        $orden->cambiarEstado(OrdenServicio::ESTADO_LISTO, $usuario);
    }

    public function test_delivery_calculates_warranty_end_in_days(): void
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $orden = $this->crearOrden($taller, null, ['garantia_tipo' => 'dias', 'garantia_valor' => 30]);

        $orden->cambiarEstado(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $usuario);
        $orden->cambiarEstado(OrdenServicio::ESTADO_EN_REPARACION, $usuario);
        $orden->cambiarEstado(OrdenServicio::ESTADO_LISTO, $usuario);
        $orden->cambiarEstado(OrdenServicio::ESTADO_ENTREGADO, $usuario);

        $orden = $orden->fresh();
        $this->assertSame(
            $orden->fecha_entrega->copy()->addDays(30)->toDateString(),
            $orden->garantia_hasta->toDateString(),
        );
    }

    public function test_state_change_is_audited(): void
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $orden = $this->crearOrden($taller);

        $orden->cambiarEstado(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $usuario);

        $this->assertDatabaseHas('auditorias', [
            'accion' => 'ACTUALIZAR',
            'tabla' => 'ordenes_servicio',
            'registro_id' => $orden->id,
            'campo' => 'estado',
            'valor_anterior' => OrdenServicio::ESTADO_RECIBIDO,
            'valor_nuevo' => OrdenServicio::ESTADO_EN_DIAGNOSTICO,
        ]);
    }
}
