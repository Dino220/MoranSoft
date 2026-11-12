<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\CotizacionDetalle;
use App\Models\Equipo;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CotizacionAjusteTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Sucursal $sucursal;

    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->taller = Taller::factory()->create();
        $this->sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
        $this->cliente = Cliente::factory()->create(['taller_id' => $this->taller->id]);
    }

    /** Cotización en borrador con una línea de $precio más 15% de IVA. */
    private function cotizacion(float $precio): Cotizacion
    {
        $cotizacion = Cotizacion::create([
            'taller_id' => $this->taller->id,
            'sucursal_id' => $this->sucursal->id,
            'cliente_id' => $this->cliente->id,
            'equipo_id' => Equipo::factory()->create([
                'taller_id' => $this->taller->id,
                'cliente_id' => $this->cliente->id,
            ])->id,
        ]);

        $this->linea($cotizacion, $precio);

        return $cotizacion->fresh();
    }

    private function linea(Cotizacion $cotizacion, float $precio): void
    {
        CotizacionDetalle::create([
            'taller_id' => $this->taller->id,
            'cotizacion_id' => $cotizacion->id,
            'tipo' => 'mano_obra',
            'descripcion' => 'Reparación',
            'cantidad' => 1,
            'precio_unitario' => $precio,
            'descuento' => 0,
            'iva_porcentaje' => 15,
        ]);
    }

    public function test_percentage_adjustment_raises_subtotal_iva_and_total(): void
    {
        $cotizacion = $this->cotizacion(200);

        $cotizacion->ajustarGanancia(Cotizacion::AJUSTE_PORCENTAJE, 15);
        $cotizacion->refresh();

        $this->assertSame(30.0, (float) $cotizacion->ajuste_monto);
        $this->assertSame(230.0, (float) $cotizacion->subtotal);
        $this->assertSame(34.5, (float) $cotizacion->iva);
        $this->assertSame(264.5, (float) $cotizacion->total);
    }

    public function test_fixed_amount_adjustment_is_added_as_is(): void
    {
        $cotizacion = $this->cotizacion(200);

        $cotizacion->ajustarGanancia(Cotizacion::AJUSTE_MONTO, 20);
        $cotizacion->refresh();

        $this->assertSame(20.0, (float) $cotizacion->ajuste_monto);
        $this->assertSame(220.0, (float) $cotizacion->subtotal);
        $this->assertSame(33.0, (float) $cotizacion->iva);
        $this->assertSame(253.0, (float) $cotizacion->total);
    }

    public function test_adjustment_follows_the_lines_when_they_change(): void
    {
        $cotizacion = $this->cotizacion(200);
        $cotizacion->ajustarGanancia(Cotizacion::AJUSTE_PORCENTAJE, 10);

        $this->linea($cotizacion, 100);
        $cotizacion->refresh();

        // Base 300 → ajuste 10 % = 30; IVA de líneas 45 + IVA del ajuste 4,50.
        $this->assertSame(30.0, (float) $cotizacion->ajuste_monto);
        $this->assertSame(330.0, (float) $cotizacion->subtotal);
        $this->assertSame(49.5, (float) $cotizacion->iva);
        $this->assertSame(379.5, (float) $cotizacion->total);
    }

    public function test_removing_the_adjustment_restores_base_totals(): void
    {
        $cotizacion = $this->cotizacion(200);
        $cotizacion->ajustarGanancia(Cotizacion::AJUSTE_PORCENTAJE, 15);

        $cotizacion->quitarAjusteGanancia();
        $cotizacion->refresh();

        $this->assertNull($cotizacion->ajuste_tipo);
        $this->assertSame(0.0, (float) $cotizacion->ajuste_monto);
        $this->assertSame(200.0, (float) $cotizacion->subtotal);
        $this->assertSame(230.0, (float) $cotizacion->total);
    }

    public function test_negative_adjustment_is_rejected(): void
    {
        $this->expectException(DomainException::class);

        $this->cotizacion(200)->ajustarGanancia(Cotizacion::AJUSTE_MONTO, -5);
    }

    public function test_percentage_above_100_is_rejected(): void
    {
        $this->expectException(DomainException::class);

        $this->cotizacion(200)->ajustarGanancia(Cotizacion::AJUSTE_PORCENTAJE, 101);
    }

    public function test_adjustment_is_only_allowed_in_draft(): void
    {
        $cotizacion = $this->cotizacion(200);
        $cotizacion->emitir();

        $this->expectException(DomainException::class);

        $cotizacion->fresh()->ajustarGanancia(Cotizacion::AJUSTE_PORCENTAJE, 10);
    }

    public function test_converted_order_carries_the_adjustment_as_a_line(): void
    {
        $usuario = Usuario::factory()->create(['taller_id' => $this->taller->id]);
        $cotizacion = $this->cotizacion(200);
        $cotizacion->ajustarGanancia(Cotizacion::AJUSTE_PORCENTAJE, 15);
        $cotizacion->emitir();
        $cotizacion->aprobar();

        $orden = $cotizacion->fresh()->convertirEnOrden($usuario);

        $this->assertSame(264.5, (float) $orden->fresh()->total);
    }
}
