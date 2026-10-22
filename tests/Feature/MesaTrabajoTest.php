<?php

namespace Tests\Feature;

use App\Models\OrdenNota;
use App\Models\OrdenServicio;
use App\Models\SesionTrabajo;
use App\Models\Taller;
use App\Models\Usuario;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use LogicException;
use Tests\TestCase;

class MesaTrabajoTest extends TestCase
{
    use RefreshDatabase;

    private function base(): array
    {
        $taller = Taller::factory()->create();
        $tecnico = Usuario::factory()->create(['taller_id' => $taller->id, 'costo_hora' => 8]);
        $orden = OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'recibido_por_usuario_id' => $tecnico->id,
        ]);
        $orden->cambiarEstado(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $tecnico);

        return [$taller, $tecnico, $orden->fresh()];
    }

    public function test_la_sesion_calcula_minutos_y_costo_de_mano_de_obra(): void
    {
        [, $tecnico, $orden] = $this->base();

        $this->travelTo(Carbon::parse('2026-10-21 08:00:00'));
        $sesion = SesionTrabajo::iniciar($orden, $tecnico, 'Revisión de fuente');

        $sesion->finalizar(Carbon::parse('2026-10-21 09:30:00'));

        $sesion->refresh();
        $this->assertSame(90, $sesion->minutos);
        // 1.5 horas a 8.00 la hora
        $this->assertEquals(12.0, (float) $sesion->costo_mano_obra);
        $this->assertEquals(8.0, (float) $sesion->costo_hora);
    }

    public function test_un_tecnico_no_puede_tener_dos_sesiones_abiertas(): void
    {
        [, $tecnico, $orden] = $this->base();

        $primera = SesionTrabajo::iniciar($orden, $tecnico);

        try {
            SesionTrabajo::iniciar($orden, $tecnico);
            $this->fail('Se esperaba una DomainException por sesión abierta.');
        } catch (DomainException) {
            $this->assertSame($primera->id, SesionTrabajo::abiertaDe($tecnico)?->id);
        }

        $primera->finalizar();

        $this->assertNull(SesionTrabajo::abiertaDe($tecnico));
        $this->assertNotNull(SesionTrabajo::iniciar($orden, $tecnico));
    }

    public function test_solo_se_trabaja_en_ordenes_en_diagnostico_o_reparacion(): void
    {
        $taller = Taller::factory()->create();
        $tecnico = Usuario::factory()->create(['taller_id' => $taller->id]);
        $recibida = OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'recibido_por_usuario_id' => $tecnico->id,
        ]);

        $this->expectException(DomainException::class);
        SesionTrabajo::iniciar($recibida, $tecnico);
    }

    public function test_una_sesion_no_se_cierra_dos_veces_ni_antes_de_empezar(): void
    {
        [, $tecnico, $orden] = $this->base();

        $this->travelTo(Carbon::parse('2026-10-21 08:00:00'));
        $sesion = SesionTrabajo::iniciar($orden, $tecnico);

        try {
            $sesion->finalizar(Carbon::parse('2026-10-21 07:00:00'));
            $this->fail('Se esperaba error por fin anterior al inicio.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $sesion->finalizar(Carbon::parse('2026-10-21 08:30:00'));

        $this->expectException(DomainException::class);
        $sesion->fresh()->finalizar();
    }

    public function test_costo_y_horas_de_la_orden_suman_solo_sesiones_cerradas(): void
    {
        [, $tecnico, $orden] = $this->base();

        $this->travelTo(Carbon::parse('2026-10-21 08:00:00'));
        SesionTrabajo::iniciar($orden, $tecnico)->finalizar(Carbon::parse('2026-10-21 09:00:00'));

        $this->travelTo(Carbon::parse('2026-10-21 10:00:00'));
        SesionTrabajo::iniciar($orden, $tecnico)->finalizar(Carbon::parse('2026-10-21 10:30:00'));

        // Una tercera sesión queda abierta y no cuenta todavía.
        $this->travelTo(Carbon::parse('2026-10-21 11:00:00'));
        SesionTrabajo::iniciar($orden, $tecnico);

        // 60 min a 8.00 = 8.00 y 30 min a 8.00 = 4.00
        $this->assertEquals(12.0, $orden->costoManoObra());
        $this->assertEquals(1.5, $orden->horasTrabajadas());
    }

    public function test_las_notas_se_agregan_pero_no_se_editan(): void
    {
        [, $tecnico, $orden] = $this->base();

        $nota = $orden->agregarNota($tecnico, 'Fuente con condensadores hinchados', OrdenNota::TIPO_DIAGNOSTICO);

        $this->assertSame(1, $orden->notas()->count());
        $this->assertSame(OrdenNota::TIPO_DIAGNOSTICO, $nota->tipo);

        try {
            $orden->agregarNota($tecnico, '   ');
            $this->fail('Se esperaba error por nota vacía.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        try {
            $orden->agregarNota($tecnico, 'Texto', 'otra');
            $this->fail('Se esperaba error por tipo inválido.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(LogicException::class);
        $nota->update(['texto' => 'Cambiado']);
    }
}
