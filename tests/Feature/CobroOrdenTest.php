<?php

namespace Tests\Feature;

use App\Models\OrdenDetalle;
use App\Models\OrdenServicio;
use App\Models\Pago;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CobroOrdenTest extends TestCase
{
    use RefreshDatabase;

    private function ordenConTaller(): array
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $orden = OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'sucursal_id' => $sucursal->id,
            'recibido_por_usuario_id' => $usuario->id,
        ]);

        return [$taller, $usuario, $orden];
    }

    public function test_totals_are_calculated_from_details_with_iva(): void
    {
        [$taller, , $orden] = $this->ordenConTaller();

        OrdenDetalle::create([
            'taller_id' => $taller->id,
            'orden_servicio_id' => $orden->id,
            'tipo' => 'repuesto',
            'descripcion' => 'Fuente de poder',
            'cantidad' => 2,
            'precio_unitario' => 10,
            'descuento' => 0,
            'iva_porcentaje' => 15,
        ]);

        $orden = $orden->fresh();
        $this->assertSame(20.0, (float) $orden->subtotal);
        $this->assertSame(3.0, (float) $orden->iva);
        $this->assertSame(23.0, (float) $orden->total);
    }

    public function test_partial_payment_reduces_balance_and_annulment_restores_it(): void
    {
        [$taller, $usuario, $orden] = $this->ordenConTaller();

        OrdenDetalle::create([
            'taller_id' => $taller->id, 'orden_servicio_id' => $orden->id, 'tipo' => 'mano_obra',
            'descripcion' => 'Mano de obra', 'cantidad' => 1, 'precio_unitario' => 50,
            'descuento' => 0, 'iva_porcentaje' => 0,
        ]);

        $pago = Pago::create([
            'taller_id' => $taller->id, 'orden_servicio_id' => $orden->id, 'monto' => 20,
            'forma_pago' => 'efectivo', 'usuario_id' => $usuario->id,
        ]);

        $this->assertSame(30.0, $orden->fresh()->saldo());

        $pago->anular('Digitado por error');

        $this->assertSame(50.0, $orden->fresh()->saldo());
    }

    public function test_order_with_pending_balance_cannot_be_delivered(): void
    {
        [$taller, $usuario, $orden] = $this->ordenConTaller();

        OrdenDetalle::create([
            'taller_id' => $taller->id, 'orden_servicio_id' => $orden->id, 'tipo' => 'mano_obra',
            'descripcion' => 'Mano de obra', 'cantidad' => 1, 'precio_unitario' => 40,
            'descuento' => 0, 'iva_porcentaje' => 0,
        ]);

        $orden->cambiarEstado(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $usuario);
        $orden->cambiarEstado(OrdenServicio::ESTADO_EN_REPARACION, $usuario);
        $orden->cambiarEstado(OrdenServicio::ESTADO_LISTO, $usuario);

        $this->expectException(DomainException::class);
        $orden->cambiarEstado(OrdenServicio::ESTADO_ENTREGADO, $usuario);
    }
}
