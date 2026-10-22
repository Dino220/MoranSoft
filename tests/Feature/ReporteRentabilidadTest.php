<?php

namespace Tests\Feature;

use App\Models\OrdenDetalle;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\SesionTrabajo;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\Inventario;
use App\Services\ReporteRentabilidad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReporteRentabilidadTest extends TestCase
{
    use RefreshDatabase;

    private function base(): array
    {
        $taller = Taller::factory()->create();
        $tecnico = Usuario::factory()->create(['taller_id' => $taller->id, 'costo_hora' => 8]);
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $producto = Producto::create([
            'taller_id' => $taller->id,
            'codigo' => 'FTE-32',
            'nombre' => 'Fuente de poder 32 pulgadas',
            'precio_venta' => 40,
            'iva_porcentaje' => 15,
        ]);

        return [$taller, $tecnico, $sucursal, $producto];
    }

    private function orden(Taller $taller, Usuario $usuario, Sucursal $sucursal): OrdenServicio
    {
        return OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'sucursal_id' => $sucursal->id,
            'recibido_por_usuario_id' => $usuario->id,
        ]);
    }

    private function linea(OrdenServicio $orden, string $tipo, float $precio, ?Producto $producto = null): OrdenDetalle
    {
        return OrdenDetalle::create([
            'taller_id' => $orden->taller_id,
            'orden_servicio_id' => $orden->id,
            'tipo' => $tipo,
            'producto_id' => $producto?->id,
            'descripcion' => $tipo === 'repuesto' ? 'Fuente de poder' : 'Mano de obra',
            'cantidad' => 1,
            'precio_unitario' => $precio,
            'descuento' => 0,
            'iva_porcentaje' => 15,
        ]);
    }

    private function entregar(OrdenServicio $orden, string $fecha = '2026-10-20 10:00:00'): void
    {
        $orden->forceFill([
            'estado' => OrdenServicio::ESTADO_ENTREGADO,
            'fecha_entrega' => Carbon::parse($fecha),
        ])->saveQuietly();
    }

    /**
     * Orden con 100.00 de mano de obra y un repuesto de 40.00 que costó 20.00, más 1 hora de técnico a 8.00.
     */
    private function ordenRentable(Taller $taller, Usuario $tecnico, Sucursal $sucursal, Producto $producto): OrdenServicio
    {
        (new Inventario)->registrarEntrada($sucursal, $producto, 5, 20.00, null, null, $tecnico);

        $orden = $this->orden($taller, $tecnico, $sucursal);
        $this->linea($orden, 'mano_obra', 100);
        $repuesto = $this->linea($orden, 'repuesto', 40, $producto);
        (new Inventario)->despacharRepuesto($repuesto, $tecnico);

        $orden->cambiarEstado(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $tecnico);
        $this->travelTo(Carbon::parse('2026-10-20 08:00:00'));
        SesionTrabajo::iniciar($orden->fresh(), $tecnico)->finalizar(Carbon::parse('2026-10-20 09:00:00'));

        return $orden->fresh();
    }

    public function test_rentabilidad_de_una_orden(): void
    {
        [$taller, $tecnico, $sucursal, $producto] = $this->base();
        $orden = $this->ordenRentable($taller, $tecnico, $sucursal, $producto);

        $fila = (new ReporteRentabilidad)->deOrden($orden);

        // Ingresos sin IVA: 100 + 40. Costos: repuesto 20 y mano de obra 1 h x 8 = 8.
        $this->assertSame(140.0, $fila['ingresos']);
        $this->assertSame(20.0, $fila['costo_repuestos']);
        $this->assertSame(8.0, $fila['costo_mano_obra']);
        $this->assertSame(1.0, $fila['horas_trabajadas']);
        $this->assertSame(28.0, $fila['costo_total']);
        $this->assertSame(112.0, $fila['utilidad']);
        $this->assertSame(80.0, $fila['margen_porcentaje']);
    }

    public function test_una_orden_sin_ingresos_no_tiene_margen(): void
    {
        [$taller, $tecnico, $sucursal] = $this->base();
        $orden = $this->orden($taller, $tecnico, $sucursal);

        $fila = (new ReporteRentabilidad)->deOrden($orden);

        $this->assertSame(0.0, $fila['ingresos']);
        $this->assertNull($fila['margen_porcentaje']);
    }

    public function test_el_resumen_suma_solo_ordenes_entregadas_de_la_sucursal(): void
    {
        [$taller, $tecnico, $sucursal, $producto] = $this->base();
        $otraSucursal = Sucursal::factory()->create(['taller_id' => $taller->id]);

        $a = $this->ordenRentable($taller, $tecnico, $sucursal, $producto);
        $this->entregar($a);

        $b = $this->orden($taller, $tecnico, $sucursal);
        $this->linea($b, 'mano_obra', 50);
        $this->entregar($b);

        // No entregada: no cuenta.
        $c = $this->orden($taller, $tecnico, $sucursal);
        $this->linea($c, 'mano_obra', 500);

        // Entregada en otra sucursal: no cuenta al filtrar.
        $d = $this->orden($taller, $tecnico, $otraSucursal);
        $this->linea($d, 'mano_obra', 1000);
        $this->entregar($d);

        $resumen = (new ReporteRentabilidad)->resumen($sucursal->id);

        $this->assertSame(2, $resumen['ordenes']);
        $this->assertSame(190.0, $resumen['ingresos']);
        $this->assertSame(28.0, $resumen['costo_total']);
        $this->assertSame(162.0, $resumen['utilidad']);
        $this->assertSame(85.26, $resumen['margen_porcentaje']);
    }

    public function test_el_detalle_muestra_primero_las_ordenes_con_menos_utilidad(): void
    {
        [$taller, $tecnico, $sucursal, $producto] = $this->base();

        $rentable = $this->ordenRentable($taller, $tecnico, $sucursal, $producto);
        $this->entregar($rentable);

        $barata = $this->orden($taller, $tecnico, $sucursal);
        $this->linea($barata, 'mano_obra', 10);
        $this->entregar($barata);

        $filas = (new ReporteRentabilidad)->detalle($sucursal->id);

        $this->assertSame([$barata->numero, $rentable->numero], $filas->pluck('numero')->all());
    }

    public function test_el_resumen_respeta_el_rango_de_fechas(): void
    {
        [$taller, $tecnico, $sucursal] = $this->base();

        $antigua = $this->orden($taller, $tecnico, $sucursal);
        $this->linea($antigua, 'mano_obra', 30);
        $this->entregar($antigua, '2026-09-01 10:00:00');

        $reciente = $this->orden($taller, $tecnico, $sucursal);
        $this->linea($reciente, 'mano_obra', 70);
        $this->entregar($reciente, '2026-10-20 10:00:00');

        $resumen = (new ReporteRentabilidad)->resumen($sucursal->id, Carbon::parse('2026-10-01'), Carbon::parse('2026-10-31'));

        $this->assertSame(1, $resumen['ordenes']);
        $this->assertSame(70.0, $resumen['ingresos']);
    }
}
