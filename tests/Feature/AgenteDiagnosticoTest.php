<?php

namespace Tests\Feature;

use App\Models\AgenteSugerencia;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\ModeloEquipo;
use App\Models\OrdenServicio;
use App\Models\ReglaAgente;
use App\Models\Taller;
use App\Models\TipoEquipo;
use App\Models\Usuario;
use App\Services\AgenteDiagnostico;
use Database\Seeders\CatalogoEquiposSeeder;
use Database\Seeders\ReglasAgenteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgenteDiagnosticoTest extends TestCase
{
    use RefreshDatabase;

    private function orden(Taller $taller, string $falla, ?TipoEquipo $tipo = null): OrdenServicio
    {
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $cliente = Cliente::factory()->create(['taller_id' => $taller->id]);
        $modelo = ModeloEquipo::factory()->create($tipo ? ['tipo_equipo_id' => $tipo->id] : []);
        $equipo = Equipo::factory()->create([
            'taller_id' => $taller->id,
            'cliente_id' => $cliente->id,
            'modelo_equipo_id' => $modelo->id,
        ]);

        return OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'cliente_id' => $cliente->id,
            'equipo_id' => $equipo->id,
            'recibido_por_usuario_id' => $usuario->id,
            'falla_reportada' => $falla,
        ]);
    }

    private function regla(array $atributos = []): ReglaAgente
    {
        return ReglaAgente::create(array_merge([
            'taller_id' => null,
            'nombre' => 'Regla',
            'sintomas' => ['no enciende'],
            'causa_probable' => 'Causa',
            'accion_sugerida' => 'Acción',
        ], $atributos));
    }

    public function test_ordena_las_sugerencias_por_confianza(): void
    {
        $taller = Taller::factory()->create();
        $this->regla(['nombre' => 'A', 'sintomas' => ['no enciende', 'no prende']]);
        $this->regla(['nombre' => 'B', 'sintomas' => ['no enciende', 'sin imagen', 'pantalla negra']]);

        $sugerencias = (new AgenteDiagnostico)->sugerir($this->orden($taller, 'El televisor NO ENCIENDE'));

        $this->assertSame(['A', 'B'], $sugerencias->pluck('regla')->all());
        $this->assertSame([50.0, 33.33], $sugerencias->pluck('confianza')->all());
        $this->assertSame(['no enciende'], $sugerencias->first()['coincidencias']);
    }

    public function test_solo_usa_reglas_activas_del_tipo_y_del_taller(): void
    {
        $taller = Taller::factory()->create();
        $otroTaller = Taller::factory()->create();
        $televisor = TipoEquipo::factory()->create(['nombre' => 'Televisor']);
        $monitor = TipoEquipo::factory()->create(['nombre' => 'Monitor']);

        $this->regla(['nombre' => 'Global', 'prioridad' => 3, 'tipo_equipo_id' => $televisor->id]);
        $this->regla(['nombre' => 'Propia', 'prioridad' => 5, 'taller_id' => $taller->id]);
        $this->regla(['nombre' => 'Inactiva', 'activo' => false]);
        $this->regla(['nombre' => 'Otro tipo', 'tipo_equipo_id' => $monitor->id]);
        $this->regla(['nombre' => 'Otro taller', 'taller_id' => $otroTaller->id]);
        $this->regla(['nombre' => 'Eliminada'])->delete();

        $sugerencias = (new AgenteDiagnostico)->sugerir($this->orden($taller, 'No enciende', $televisor));

        // A igual confianza va primero la de menor número de prioridad.
        $this->assertSame(['Global', 'Propia'], $sugerencias->pluck('regla')->all());
    }

    public function test_ignora_tildes_signos_y_palabras_parciales(): void
    {
        $taller = Taller::factory()->create();
        $this->regla(['nombre' => 'Sin imagen', 'sintomas' => ['sin imagen', 'pantalla negra']]);
        $this->regla(['nombre' => 'HDMI', 'sintomas' => ['hdmi']]);

        $sugerencias = (new AgenteDiagnostico)->sugerir($this->orden($taller, 'Sin IMAGEN, pantalla negra! y el hdmix'));

        // "hdmix" no cuenta como "hdmi": el síntoma debe aparecer como palabra completa.
        $this->assertSame(['Sin imagen'], $sugerencias->pluck('regla')->all());
        $this->assertSame([100.0], $sugerencias->pluck('confianza')->all());
    }

    public function test_respeta_el_maximo_y_no_devuelve_nada_sin_coincidencias(): void
    {
        $taller = Taller::factory()->create();
        foreach (['A', 'B', 'C'] as $nombre) {
            $this->regla(['nombre' => $nombre]);
        }

        $this->assertCount(2, (new AgenteDiagnostico)->sugerir($this->orden($taller, 'No enciende'), 2));
        $this->assertCount(0, (new AgenteDiagnostico)->sugerir($this->orden($taller, 'Se escucha un zumbido')));
    }

    public function test_guarda_las_sugerencias_y_las_estadisticas_de_utilidad(): void
    {
        $taller = Taller::factory()->create();
        $tecnico = Usuario::factory()->create(['taller_id' => $taller->id]);
        $regla = $this->regla(['nombre' => 'Fuente']);
        $agente = new AgenteDiagnostico;

        $primera = $this->orden($taller, 'No enciende');
        $segunda = $this->orden($taller, 'No enciende nada');

        $agente->sugerir($primera);
        $agente->sugerir($primera);
        $this->assertSame(1, AgenteSugerencia::withoutGlobalScopes()->where('orden_servicio_id', $primera->id)->count());

        $agente->sugerir($segunda);

        $sugerencia = AgenteSugerencia::withoutGlobalScopes()->where('orden_servicio_id', $primera->id)->firstOrFail();
        $agente->valorar($sugerencia, true, $tecnico);

        $this->assertTrue($sugerencia->fresh()->util);
        $this->assertSame($tecnico->id, $sugerencia->fresh()->valorada_por_usuario_id);

        $fila = $agente->estadisticas($taller->id)->first();
        $this->assertSame($regla->id, $fila['regla_id']);
        $this->assertSame(2, $fila['sugerencias']);
        $this->assertSame(1, $fila['valoradas']);
        $this->assertSame(1, $fila['utiles']);
        $this->assertSame(100.0, $fila['tasa_utilidad']);
    }

    public function test_volver_a_sugerir_no_borra_la_valoracion(): void
    {
        $taller = Taller::factory()->create();
        $tecnico = Usuario::factory()->create(['taller_id' => $taller->id]);
        $this->regla();
        $agente = new AgenteDiagnostico;
        $orden = $this->orden($taller, 'No enciende');

        $agente->sugerir($orden);
        $sugerencia = AgenteSugerencia::withoutGlobalScopes()->firstOrFail();
        $agente->valorar($sugerencia, false, $tecnico);

        $agente->sugerir($orden);

        $this->assertFalse($sugerencia->fresh()->util);
    }

    public function test_la_base_global_de_televisores_sugiere_la_fuente_cuando_no_enciende(): void
    {
        $this->seed([CatalogoEquiposSeeder::class, ReglasAgenteSeeder::class]);

        $taller = Taller::factory()->create();
        $televisor = TipoEquipo::query()->where('nombre', 'Televisor')->firstOrFail();

        $sugerencias = (new AgenteDiagnostico)->sugerir($this->orden($taller, 'El televisor no enciende y no prende', $televisor));

        $this->assertSame('TV no enciende', $sugerencias->first()['regla']);
        $this->assertStringContainsStringIgnoringCase('fuente', $sugerencias->first()['causa_probable']);
    }
}
