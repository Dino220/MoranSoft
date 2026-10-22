<?php

namespace Tests\Feature;

use App\Models\GuiaRemision;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\TransferenciaInventario;
use App\Models\Usuario;
use App\Services\Inventario;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuiaRemisionTest extends TestCase
{
    use RefreshDatabase;

    private function base(): array
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $matriz = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $norte = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $sur = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $producto = Producto::create([
            'taller_id' => $taller->id,
            'codigo' => 'FTE-32',
            'nombre' => 'Fuente de poder 32 pulgadas',
            'precio_venta' => 25,
            'iva_porcentaje' => 15,
        ]);

        (new Inventario)->registrarEntrada($matriz, $producto, 20, 5.00, null, null, $usuario);

        return [$taller, $usuario, $matriz, $norte, $sur, $producto];
    }

    private function transferir(Sucursal $origen, Sucursal $destino, Producto $producto, float $cantidad, Usuario $usuario): TransferenciaInventario
    {
        return (new Inventario)->transferir($origen, $destino, $producto, $cantidad, $usuario);
    }

    public function test_emite_una_guia_con_varias_transferencias_del_mismo_trayecto(): void
    {
        [, $usuario, $matriz, $norte, , $producto] = $this->base();
        $primera = $this->transferir($matriz, $norte, $producto, 2, $usuario);
        $segunda = $this->transferir($matriz, $norte, $producto, 3, $usuario);

        $guia = GuiaRemision::emitir([$primera, $segunda], $usuario, 'Transportes Ana', 'Frágil');

        $this->assertSame(GuiaRemision::EMITIDA, $guia->estado);
        $this->assertStringStartsWith('GRM-', $guia->numero);
        $this->assertSame($matriz->id, $guia->sucursal_origen_id);
        $this->assertSame($norte->id, $guia->sucursal_destino_id);
        $this->assertSame($usuario->id, $guia->emitida_por_usuario_id);
        $this->assertSame(2, $guia->detalles()->count());
        $this->assertSame([2.0, 3.0], $guia->lineas()->pluck('cantidad')->all());
        $this->assertSame('FTE-32', $guia->lineas()->first()['codigo']);
    }

    public function test_tambien_acepta_los_ids_de_las_transferencias(): void
    {
        [, $usuario, $matriz, $norte, , $producto] = $this->base();
        $transferencia = $this->transferir($matriz, $norte, $producto, 1, $usuario);

        $guia = GuiaRemision::emitir([$transferencia->id], $usuario);

        $this->assertSame(1, $guia->detalles()->count());
    }

    public function test_valida_lo_que_puede_ir_en_una_guia(): void
    {
        [$taller, $usuario, $matriz, $norte, $sur, $producto] = $this->base();
        $aNorte = $this->transferir($matriz, $norte, $producto, 1, $usuario);
        $aSur = $this->transferir($matriz, $sur, $producto, 1, $usuario);

        foreach ([
            'vacía' => fn () => GuiaRemision::emitir([], $usuario),
            'destinos distintos' => fn () => GuiaRemision::emitir([$aNorte, $aSur], $usuario),
            'otro taller' => fn () => GuiaRemision::emitir([$aNorte], Usuario::factory()->create(['taller_id' => Taller::factory()->create()->id])),
        ] as $caso => $accion) {
            try {
                $accion();
                $this->fail("Se esperaba una DomainException en el caso: {$caso}.");
            } catch (DomainException) {
                $this->addToAssertionCount(1);
            }
        }

        GuiaRemision::emitir([$aNorte], $usuario);

        $this->expectException(DomainException::class);
        GuiaRemision::emitir([$aNorte], $usuario);
    }

    public function test_solo_personal_del_destino_recibe_la_guia(): void
    {
        [$taller, $usuario, $matriz, $norte, $sur, $producto] = $this->base();
        $guia = GuiaRemision::emitir([$this->transferir($matriz, $norte, $producto, 2, $usuario)], $usuario);

        $deSur = Usuario::factory()->create(['taller_id' => $taller->id]);
        $deSur->sucursales()->attach($sur->id, ['es_principal' => true]);

        try {
            $guia->recibir($deSur);
            $this->fail('Se esperaba error: la persona es de otra sucursal.');
        } catch (DomainException) {
            $this->assertSame(GuiaRemision::EMITIDA, $guia->fresh()->estado);
        }

        $deNorte = Usuario::factory()->create(['taller_id' => $taller->id]);
        $deNorte->sucursales()->attach($norte->id, ['es_principal' => true]);

        $guia->recibir($deNorte, 'Llegó completo');

        $this->assertSame(GuiaRemision::RECIBIDA, $guia->fresh()->estado);
        $this->assertSame($deNorte->id, $guia->fresh()->recibida_por_usuario_id);
        $this->assertSame('Llegó completo', $guia->fresh()->observaciones_recepcion);
        $this->assertNotNull($guia->fresh()->recibida_at);
    }

    public function test_quien_no_esta_asignado_a_sucursales_puede_recibir_y_no_se_recibe_dos_veces(): void
    {
        [, $usuario, $matriz, $norte, , $producto] = $this->base();
        $guia = GuiaRemision::emitir([$this->transferir($matriz, $norte, $producto, 2, $usuario)], $usuario);

        $guia->recibir($usuario);

        $this->expectException(DomainException::class);
        $guia->fresh()->recibir($usuario);
    }

    public function test_anular_libera_las_transferencias_y_exige_motivo(): void
    {
        [, $usuario, $matriz, $norte, , $producto] = $this->base();
        $transferencia = $this->transferir($matriz, $norte, $producto, 2, $usuario);
        $guia = GuiaRemision::emitir([$transferencia], $usuario);

        try {
            $guia->anular('  ');
            $this->fail('Se esperaba error por falta de motivo.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $guia->anular('Error en el transportista');

        $this->assertSame(GuiaRemision::ANULADA, $guia->fresh()->estado);
        $this->assertSame(0, $guia->detalles()->count());

        // La transferencia puede ir en una guía nueva.
        $nueva = GuiaRemision::emitir([$transferencia], $usuario);
        $this->assertSame(GuiaRemision::EMITIDA, $nueva->estado);
        $this->assertNotSame($guia->numero, $nueva->numero);
    }

    public function test_una_guia_recibida_no_se_anula(): void
    {
        [, $usuario, $matriz, $norte, , $producto] = $this->base();
        $guia = GuiaRemision::emitir([$this->transferir($matriz, $norte, $producto, 2, $usuario)], $usuario);
        $guia->recibir($usuario);

        $this->expectException(DomainException::class);
        $guia->fresh()->anular('Tarde');
    }
}
