<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\CotizacionDetalle;
use App\Models\Equipo;
use App\Models\OrdenServicio;
use App\Models\Pago;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\ReporteReparaciones;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReporteReparacionesTest extends TestCase
{
    use RefreshDatabase;

    private function cotizacion(Taller $taller, Sucursal $sucursal, Cliente $cliente, float $precio): Cotizacion
    {
        $cotizacion = Cotizacion::create([
            'taller_id' => $taller->id,
            'sucursal_id' => $sucursal->id,
            'cliente_id' => $cliente->id,
            'equipo_id' => Equipo::factory()->create(['taller_id' => $taller->id, 'cliente_id' => $cliente->id])->id,
        ]);

        CotizacionDetalle::create([
            'taller_id' => $taller->id,
            'cotizacion_id' => $cotizacion->id,
            'tipo' => 'mano_obra',
            'descripcion' => 'Reparación',
            'cantidad' => 1,
            'precio_unitario' => $precio,
            'descuento' => 0,
            'iva_porcentaje' => 0,
        ]);

        return $cotizacion->fresh();
    }

    public function test_report_separates_quoted_approved_and_drafts(): void
    {
        $taller = Taller::factory()->create();
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $cliente = Cliente::factory()->create(['taller_id' => $taller->id]);

        $borrador = $this->cotizacion($taller, $sucursal, $cliente, 500);
        $enviada = $this->cotizacion($taller, $sucursal, $cliente, 100);
        $aprobada = $this->cotizacion($taller, $sucursal, $cliente, 200);

        $enviada->emitir();
        $aprobada->emitir();
        $aprobada->aprobar();

        $resumen = (new ReporteReparaciones())->resumen();

        $this->assertSame(2, $resumen['cotizaciones_emitidas']);
        $this->assertSame(300.0, $resumen['monto_cotizado']);
        $this->assertSame(1, $resumen['cotizaciones_aprobadas']);
        $this->assertSame(200.0, $resumen['monto_aprobado']);
        $this->assertSame(66.67, $resumen['tasa_aprobacion']);
        $this->assertSame(Cotizacion::BORRADOR, $borrador->fresh()->estado);
    }

    public function test_approved_quote_converts_into_order_with_same_lines(): void
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $cliente = Cliente::factory()->create(['taller_id' => $taller->id]);

        $cotizacion = $this->cotizacion($taller, $sucursal, $cliente, 80);
        $cotizacion->emitir();
        $cotizacion->aprobar();

        $orden = $cotizacion->fresh()->convertirEnOrden($usuario);

        $this->assertSame(Cotizacion::CONVERTIDA, $cotizacion->fresh()->estado);
        $this->assertSame($orden->id, $cotizacion->fresh()->orden_servicio_id);
        $this->assertSame(80.0, (float) $orden->fresh()->total);
    }

    public function test_draft_quote_cannot_be_converted(): void
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $cliente = Cliente::factory()->create(['taller_id' => $taller->id]);

        $cotizacion = $this->cotizacion($taller, $sucursal, $cliente, 80);

        $this->expectException(DomainException::class);
        $cotizacion->convertirEnOrden($usuario);
    }

    public function test_report_compares_quoted_realized_and_collected(): void
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $cliente = Cliente::factory()->create(['taller_id' => $taller->id]);

        $cotizacion = $this->cotizacion($taller, $sucursal, $cliente, 100);
        $cotizacion->emitir();
        $cotizacion->aprobar();
        $orden = $cotizacion->fresh()->convertirEnOrden($usuario);

        $orden->cambiarEstado(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $usuario);
        $orden->cambiarEstado(OrdenServicio::ESTADO_EN_REPARACION, $usuario);
        $orden->cambiarEstado(OrdenServicio::ESTADO_LISTO, $usuario);

        Pago::create([
            'taller_id' => $taller->id,
            'orden_servicio_id' => $orden->id,
            'monto' => 60,
            'forma_pago' => 'efectivo',
            'usuario_id' => $usuario->id,
        ]);

        // Sin saldo pendiente no se puede entregar; se cobra el resto antes.
        Pago::create([
            'taller_id' => $taller->id,
            'orden_servicio_id' => $orden->id,
            'monto' => 40,
            'forma_pago' => 'transferencia',
            'usuario_id' => $usuario->id,
        ]);

        $orden->cambiarEstado(OrdenServicio::ESTADO_ENTREGADO, $usuario);

        $resumen = (new ReporteReparaciones())->resumen();

        $this->assertSame(100.0, $resumen['monto_cotizado']);
        $this->assertSame(100.0, $resumen['monto_aprobado']);
        $this->assertSame(1, $resumen['ordenes_entregadas']);
        $this->assertSame(100.0, $resumen['monto_realizado']);
        $this->assertSame(100.0, $resumen['monto_cobrado']);
        $this->assertSame(0.0, $resumen['saldo_pendiente']);
    }
}
