<?php

namespace Tests\Feature;

use App\Models\Taller;
use App\Models\Usuario;
use App\Services\ParametrosTaller;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParametrosTallerTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_cambios_propios_se_usan_los_valores_por_defecto(): void
    {
        $taller = Taller::factory()->create();

        $parametros = new ParametrosTaller;

        $this->assertEquals(15, $parametros->obtener($taller, 'iva_porcentaje'));
        $this->assertEquals(30, $parametros->obtener($taller, 'garantia_dias_defecto'));
        $this->assertEquals(ParametrosTaller::POR_DEFECTO, $parametros->todos($taller));
    }

    public function test_un_cambio_se_guarda_y_queda_auditado(): void
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $parametros = new ParametrosTaller;

        $parametros->establecer($taller, 'garantia_dias_defecto', 90, $usuario);

        $this->assertEquals(90, $parametros->obtener($taller->fresh(), 'garantia_dias_defecto'));
        // Los demás siguen con su valor por defecto.
        $this->assertEquals(15, $parametros->obtener($taller->fresh(), 'iva_porcentaje'));
        $this->assertDatabaseHas('auditorias', [
            'tabla' => 'talleres',
            'registro_id' => $taller->id,
            'campo' => 'configuracion.garantia_dias_defecto',
            'valor_anterior' => '30',
            'valor_nuevo' => '90',
            'usuario_id' => $usuario->id,
        ]);
    }

    public function test_cada_taller_tiene_sus_propios_parametros(): void
    {
        $uno = Taller::factory()->create();
        $dos = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $uno->id]);
        $parametros = new ParametrosTaller;

        $parametros->establecer($uno, 'cotizacion_validez_dias', 15, $usuario);

        $this->assertEquals(15, $parametros->obtener($uno->fresh(), 'cotizacion_validez_dias'));
        $this->assertEquals(7, $parametros->obtener($dos->fresh(), 'cotizacion_validez_dias'));
    }

    public function test_poner_el_mismo_valor_no_genera_auditoria(): void
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);

        (new ParametrosTaller)->establecer($taller, 'iva_porcentaje', 15, $usuario);

        $this->assertDatabaseMissing('auditorias', ['campo' => 'configuracion.iva_porcentaje']);
    }

    public function test_rechaza_parametros_inexistentes_y_valores_invalidos(): void
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $parametros = new ParametrosTaller;

        foreach ([
            fn () => $parametros->obtener($taller, 'no_existe'),
            fn () => $parametros->establecer($taller, 'no_existe', 1, $usuario),
            fn () => $parametros->establecer($taller, 'stock_minimo_defecto', -1, $usuario),
            fn () => $parametros->establecer($taller, 'iva_porcentaje', 120, $usuario),
        ] as $accion) {
            try {
                $accion();
                $this->fail('Se esperaba una DomainException.');
            } catch (DomainException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
