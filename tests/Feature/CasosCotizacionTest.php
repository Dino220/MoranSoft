<?php

namespace Tests\Feature;

use App\Models\CategoriaProducto;
use App\Models\Cotizacion;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\ReglaAgente;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\ParametrosTaller;
use Database\Seeders\CatalogoEquiposSeeder;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CasosCotizacionTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private Usuario $tecnico;

    private Sucursal $sucursal;

    private int $clientes = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class, CatalogoEquiposSeeder::class]);
        $this->taller = Taller::factory()->create();
        $rolP = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $rolT = (int) Rol::query()->where('nombre', 'TECNICO')->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolP]);
        $this->tecnico = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolT]);
        $this->sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
    }

    private function fuente(array $extra = []): Producto
    {
        return Producto::create($extra + ['taller_id' => $this->taller->id, 'codigo' => 'FUE-43', 'nombre' => 'Fuente de poder 43', 'unidad' => 'unidad', 'precio_venta' => 50, 'iva_porcentaje' => 15, 'activo' => true]);
    }

    private function cotizarConCaso(ReglaAgente $caso): Cotizacion
    {
        $samsung = Marca::query()->where('nombre', 'Samsung')->firstOrFail();

        $this->actingAs($this->propietario)->post('/cotizaciones', [
            'sucursal_id' => $this->sucursal->id,
            'cliente_nuevo' => ['nombres' => 'Luis', 'apellidos' => 'Mora', 'identificacion' => '09234567'.str_pad((string) ++$this->clientes, 2, '0', STR_PAD_LEFT)],
            'equipo_nuevo' => ['marca_id' => $samsung->id, 'modelo' => 'UN43X'],
            'regla_id' => $caso->id,
        ])->assertSessionHasNoErrors();

        return Cotizacion::query()->latest('id')->firstOrFail();
    }

    private function casoRepuesto(Producto $producto, ?float $manoObra = null): ReglaAgente
    {
        return ReglaAgente::create([
            'taller_id' => $this->taller->id, 'nombre' => 'TV no enciende', 'sintomas' => ['no enciende'], 'causa_probable' => 'Fuente', 'accion_sugerida' => 'Cambiar fuente',
            'modo_precio' => ReglaAgente::MODO_REPUESTO, 'producto_sugerido_id' => $producto->id, 'mano_obra_incluida' => $manoObra,
        ]);
    }

    public function test_el_repuesto_se_cotiza_con_la_mano_de_obra_del_caso_ya_sumada(): void
    {
        $cotizacion = $this->cotizarConCaso($this->casoRepuesto($this->fuente(), 15));

        $linea = $cotizacion->detalles()->firstOrFail();
        $this->assertSame('repuesto', $linea->tipo);
        $this->assertEqualsWithDelta(65.00, (float) $linea->precio_unitario, 0.001);
        $this->assertEqualsWithDelta(15.00, (float) $linea->mano_obra_incluida, 0.001);
    }

    public function test_sin_valor_en_el_caso_se_usa_el_del_producto_y_luego_el_de_la_categoria(): void
    {
        $conProducto = $this->fuente(['mano_obra_incluida' => 20]);
        $this->assertEqualsWithDelta(70.00, (float) $this->cotizarConCaso($this->casoRepuesto($conProducto))->detalles()->firstOrFail()->precio_unitario, 0.001);

        $categoria = CategoriaProducto::create(['taller_id' => $this->taller->id, 'nombre' => 'Fuentes', 'prefijo' => 'FUE', 'mano_obra_incluida' => 10]);
        $otra = $this->fuente(['codigo' => 'FUE-50', 'nombre' => 'Fuente 50', 'categoria_id' => $categoria->id]);
        $this->assertEqualsWithDelta(60.00, (float) $this->cotizarConCaso($this->casoRepuesto($otra))->detalles()->firstOrFail()->precio_unitario, 0.001);
    }

    public function test_si_el_taller_no_incluye_mano_de_obra_se_cotiza_solo_el_repuesto(): void
    {
        (new ParametrosTaller)->establecer($this->taller, 'cotizacion_mano_obra_incluida', 0, $this->propietario);

        $linea = $this->cotizarConCaso($this->casoRepuesto($this->fuente(), 15))->detalles()->firstOrFail();

        $this->assertEqualsWithDelta(50.00, (float) $linea->precio_unitario, 0.001);
        $this->assertEqualsWithDelta(0.00, (float) $linea->mano_obra_incluida, 0.001);
    }

    public function test_un_caso_de_tarifa_fija_cotiza_ese_valor(): void
    {
        $caso = ReglaAgente::create(['taller_id' => $this->taller->id, 'nombre' => 'Revisión', 'sintomas' => ['revisar'], 'causa_probable' => 'x', 'accion_sugerida' => 'y', 'modo_precio' => ReglaAgente::MODO_FIJO, 'precio_fijo' => 12.5]);

        $linea = $this->cotizarConCaso($caso)->detalles()->firstOrFail();

        $this->assertSame('mano_obra', $linea->tipo);
        $this->assertEqualsWithDelta(12.50, (float) $linea->precio_unitario, 0.001);
    }

    public function test_el_formulario_muestra_el_precio_del_caso_con_la_mano_de_obra(): void
    {
        $this->casoRepuesto($this->fuente(), 15);

        $this->actingAs($this->propietario)->get('/cotizaciones/nueva')->assertOk()->assertSee('TV no enciende')->assertSee('65');
    }

    public function test_el_administrador_crea_un_caso_con_sintomas_por_linea(): void
    {
        $fuente = $this->fuente();

        $this->actingAs($this->propietario)->post('/casos', [
            'nombre' => 'No prende', 'sintomas' => "no prende\nno enciende, luz roja", 'causa_probable' => 'Fuente', 'accion_sugerida' => 'Cambiar',
            'modo_precio' => 'repuesto', 'producto_sugerido_id' => $fuente->id, 'mano_obra_incluida' => 12, 'prioridad' => 3,
        ])->assertSessionHasNoErrors()->assertRedirect(route('casos.index'));

        $caso = ReglaAgente::where('nombre', 'No prende')->firstOrFail();
        $this->assertSame(['no prende', 'no enciende', 'luz roja'], $caso->sintomas);
        $this->assertSame($this->taller->id, $caso->taller_id);
        $this->actingAs($this->propietario)->get('/casos')->assertOk()->assertSee('No prende')->assertSee('Repuesto con mano de obra incluida');
    }

    public function test_cada_modo_exige_sus_datos(): void
    {
        $base = ['nombre' => 'X', 'sintomas' => 'a', 'causa_probable' => 'c', 'accion_sugerida' => 'a', 'prioridad' => 5];

        $this->actingAs($this->propietario)->post('/casos', $base + ['modo_precio' => 'repuesto'])->assertSessionHasErrors('producto_sugerido_id');
        $this->actingAs($this->propietario)->post('/casos', $base + ['modo_precio' => 'fijo'])->assertSessionHasErrors('precio_fijo');
        $this->actingAs($this->propietario)->post('/casos', $base + ['modo_precio' => 'servicio'])->assertSessionHasErrors('servicio_codigo');
        $this->assertSame(0, ReglaAgente::count());
    }

    public function test_personalizar_un_caso_base_crea_una_copia_que_lo_reemplaza_y_se_puede_restaurar(): void
    {
        $base = ReglaAgente::create(['taller_id' => null, 'nombre' => 'Sin sonido', 'sintomas' => ['sin sonido'], 'causa_probable' => 'Parlante', 'accion_sugerida' => 'Revisar']);

        $this->actingAs($this->propietario)->put('/casos/'.$base->id, [
            'nombre' => 'Sin sonido (taller)', 'sintomas' => 'sin sonido', 'causa_probable' => 'Amplificador', 'accion_sugerida' => 'Cambiar',
            'modo_precio' => 'fijo', 'precio_fijo' => 30, 'prioridad' => 2,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Sin sonido', $base->fresh()->nombre);
        $visibles = ReglaAgente::visiblesParaTaller($this->taller->id)->pluck('nombre')->all();
        $this->assertSame(['Sin sonido (taller)'], $visibles);

        $copia = ReglaAgente::where('reemplaza_id', $base->id)->firstOrFail();
        $this->actingAs($this->propietario)->delete('/casos/'.$copia->id)->assertSessionHas('exito');

        $this->assertSame(['Sin sonido'], ReglaAgente::visiblesParaTaller($this->taller->id)->pluck('nombre')->all());
    }

    public function test_desactivar_un_caso_base_solo_lo_apaga_para_este_taller(): void
    {
        $base = ReglaAgente::create(['taller_id' => null, 'nombre' => 'HDMI', 'sintomas' => ['hdmi'], 'causa_probable' => 'Puerto', 'accion_sugerida' => 'Revisar']);

        $this->actingAs($this->propietario)->post('/casos/'.$base->id.'/activo')->assertSessionHas('exito');

        $this->assertTrue($base->fresh()->activo);
        $this->assertFalse(ReglaAgente::visiblesParaTaller($this->taller->id)->firstOrFail()->activo);

        $otroTaller = Taller::factory()->create();
        $this->assertTrue(ReglaAgente::visiblesParaTaller($otroTaller->id)->firstOrFail()->activo);
    }

    public function test_los_casos_base_no_se_borran_y_un_tecnico_no_los_administra(): void
    {
        $base = ReglaAgente::create(['taller_id' => null, 'nombre' => 'HDMI', 'sintomas' => ['hdmi'], 'causa_probable' => 'Puerto', 'accion_sugerida' => 'Revisar']);

        $this->actingAs($this->propietario)->delete('/casos/'.$base->id)->assertSessionHasErrors('accion');
        $this->actingAs($this->tecnico)->get('/casos')->assertForbidden();
    }

    public function test_las_categorias_guardan_la_mano_de_obra_incluida(): void
    {
        $categoria = CategoriaProducto::create(['taller_id' => $this->taller->id, 'nombre' => 'Fuentes', 'prefijo' => 'FUE']);

        $this->actingAs($this->propietario)->put('/categorias/'.$categoria->id, ['mano_obra_incluida' => 18])->assertSessionHas('exito');

        $this->assertEqualsWithDelta(18.00, (float) $categoria->fresh()->mano_obra_incluida, 0.001);
    }
}
