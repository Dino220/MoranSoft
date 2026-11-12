<?php

namespace Tests\Feature;

use App\Models\AmpliacionOrden;
use App\Models\CategoriaProducto;
use App\Models\InsumoBase;
use App\Models\InventarioLote;
use App\Models\InventarioSucursal;
use App\Models\MovimientoInventario;
use App\Models\OrdenDetalle;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\SolicitudInsumo;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\CierresDeTrabajo;
use App\Services\ParametrosTaller;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperacionContadorTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private Usuario $tecnico;

    private OrdenServicio $orden;

    private Producto $estano;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
        $rolP = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $rolT = (int) Rol::query()->where('nombre', 'TECNICO')->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolP]);
        $this->tecnico = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolT]);

        $this->orden = OrdenServicio::factory()->create(['taller_id' => $this->taller->id, 'recibido_por_usuario_id' => $this->propietario->id, 'tecnico_id' => $this->tecnico->id]);
        $this->orden->forceFill(['estado' => OrdenServicio::ESTADO_EN_REPARACION])->saveQuietly();

        $this->estano = Producto::create(['taller_id' => $this->taller->id, 'codigo' => 'ESTANO', 'nombre' => 'Estaño', 'unidad' => 'g', 'precio_venta' => 1, 'iva_porcentaje' => 15, 'activo' => true]);
        $this->conStock($this->estano, 500, 0.05);
        InsumoBase::create(['taller_id' => $this->taller->id, 'producto_id' => $this->estano->id, 'cantidad' => 20]);
    }

    private function conStock(Producto $producto, float $cantidad, float $costo): void
    {
        InventarioSucursal::create(['taller_id' => $this->taller->id, 'sucursal_id' => $this->orden->sucursal_id, 'producto_id' => $producto->id, 'stock' => $cantidad, 'stock_minimo' => 10]);
        InventarioLote::create(['taller_id' => $this->taller->id, 'sucursal_id' => $this->orden->sucursal_id, 'producto_id' => $producto->id, 'referencia_compra' => 'X', 'costo_unitario' => $costo, 'cantidad_inicial' => $cantidad, 'cantidad_disponible' => $cantidad, 'fecha_ingreso' => now()]);
    }

    private function stock(): float
    {
        return (float) InventarioSucursal::where('producto_id', $this->estano->id)->value('stock');
    }

    public function test_registrar_el_uso_descuenta_inventario_y_cuenta_en_el_costo_real(): void
    {
        $this->actingAs($this->tecnico)->post('/ordenes/'.$this->orden->id.'/insumos-base/registrar')->assertSessionHas('exito');

        $this->assertSame(480.0, $this->stock());
        $this->assertSame(1, OrdenDetalle::where('orden_servicio_id', $this->orden->id)->where('producto_id', $this->estano->id)->count());

        $costos = app(CierresDeTrabajo::class)->costoPorOrden(collect([$this->orden]), $this->taller->id);
        $this->assertSame(1.0, $costos[$this->orden->id]['repuestos']);

        $this->actingAs($this->tecnico)->post('/ordenes/'.$this->orden->id.'/insumos-base/registrar')->assertSessionHasErrors('accion');
        $this->assertSame(480.0, $this->stock());
    }

    public function test_se_usa_la_cantidad_aprobada_para_esa_orden(): void
    {
        $s = SolicitudInsumo::create(['taller_id' => $this->taller->id, 'orden_servicio_id' => $this->orden->id, 'producto_id' => $this->estano->id, 'cantidad_prevista' => 20, 'cantidad_solicitada' => 50, 'motivo' => 'Placa con muchas sueldas', 'solicitante_id' => $this->tecnico->id]);
        $s->resolver(true, $this->propietario);

        $this->actingAs($this->tecnico)->post('/ordenes/'.$this->orden->id.'/insumos-base/registrar')->assertSessionHas('exito');

        $this->assertSame(450.0, $this->stock());
    }

    public function test_sin_stock_suficiente_no_se_registra_nada(): void
    {
        InventarioSucursal::where('producto_id', $this->estano->id)->update(['stock' => 5]);

        $this->actingAs($this->tecnico)->post('/ordenes/'.$this->orden->id.'/insumos-base/registrar')->assertSessionHasErrors('accion');
        $this->assertSame(0, OrdenDetalle::where('orden_servicio_id', $this->orden->id)->count());
    }

    public function test_trabajo_adicional_propuesto_y_aprobado_se_suma_a_la_orden(): void
    {
        (new ParametrosTaller)->establecer($this->taller, 'politica_precio', 2, $this->propietario);

        $this->actingAs($this->tecnico)->post('/ordenes/'.$this->orden->id.'/ampliaciones', [
            'descripcion' => 'Cambio de ventilador', 'precio' => 15, 'motivo' => 'El ventilador está trabado',
        ])->assertSessionHas('exito');

        $a = AmpliacionOrden::firstOrFail();
        $this->assertSame(AmpliacionOrden::PENDIENTE, $a->estado);
        $this->assertSame(0, OrdenDetalle::where('orden_servicio_id', $this->orden->id)->count());

        $this->actingAs($this->tecnico)->post('/ampliaciones/'.$a->id.'/aprobar')->assertForbidden();

        $this->actingAs($this->propietario)->post('/ampliaciones/'.$a->id.'/aprobar', ['precio' => 12])->assertSessionHas('exito');

        $this->assertSame(AmpliacionOrden::APROBADA, $a->fresh()->estado);
        $linea = OrdenDetalle::where('orden_servicio_id', $this->orden->id)->firstOrFail();
        $this->assertSame('Cambio de ventilador', $linea->descripcion);
        $this->assertEqualsWithDelta(12.00, (float) $linea->precio_unitario, 0.001);
        $this->assertGreaterThan(0, (float) $this->orden->fresh()->subtotal);
    }

    public function test_trabajo_adicional_rechazado_no_cambia_la_orden(): void
    {
        (new ParametrosTaller)->establecer($this->taller, 'politica_precio', 2, $this->propietario);

        $this->actingAs($this->tecnico)->post('/ordenes/'.$this->orden->id.'/ampliaciones', ['descripcion' => 'Extra', 'precio' => 10, 'motivo' => 'Se vio otra falla'])->assertSessionHas('exito');
        $a = AmpliacionOrden::firstOrFail();

        $this->actingAs($this->propietario)->post('/ampliaciones/'.$a->id.'/rechazar', ['nota_resolucion' => 'No vale la pena'])->assertSessionHas('exito');

        $this->assertSame(AmpliacionOrden::RECHAZADA, $a->fresh()->estado);
        $this->assertSame(0, OrdenDetalle::where('orden_servicio_id', $this->orden->id)->count());
    }

    public function test_el_motivo_del_trabajo_adicional_es_obligatorio(): void
    {
        (new ParametrosTaller)->establecer($this->taller, 'politica_precio', 2, $this->propietario);

        $this->actingAs($this->tecnico)->post('/ordenes/'.$this->orden->id.'/ampliaciones', ['descripcion' => 'Extra', 'precio' => 10])->assertSessionHasErrors('motivo');
    }

    public function test_el_abandono_entra_a_un_centavo_y_queda_marcado(): void
    {
        $this->actingAs($this->propietario)->post('/inventario/abandono', [
            'sucursal_id' => $this->orden->sucursal_id, 'producto_id' => $this->estano->id, 'cantidad' => 30, 'motivo' => 'Samsung 43 sin retirar',
        ])->assertSessionHas('exito');

        $this->assertSame(530.0, $this->stock());
        $mov = MovimientoInventario::where('referencia_tipo', 'abandono')->firstOrFail();
        $this->assertEqualsWithDelta(0.0100, (float) $mov->costo_unitario, 0.001);

        $this->actingAs($this->propietario)->get('/inventario/movimientos')->assertOk()->assertSee('Abandono')->assertSee('Estaño');
        $this->actingAs($this->propietario)->get('/inventario/movimientos?tipo=abandono')->assertOk()->assertSee('Samsung 43 sin retirar');
    }

    public function test_el_abandono_exige_el_motivo(): void
    {
        $this->actingAs($this->propietario)->post('/inventario/abandono', [
            'sucursal_id' => $this->orden->sucursal_id, 'producto_id' => $this->estano->id, 'cantidad' => 3,
        ])->assertSessionHasErrors('motivo');
    }

    public function test_los_reportes_incluyen_tiempo_promedio_frecuentes_y_tiempo_muerto(): void
    {
        $this->actingAs($this->propietario)->get('/reportes')->assertOk()
            ->assertSee('Tiempo promedio de reparación')->assertSee('Servicios más frecuentes')
            ->assertSee('Repuestos más usados')->assertSee('Tiempo muerto de los técnicos');
    }

    public function test_las_categorias_generan_codigos_automaticos_y_no_repiten_prefijo(): void
    {
        $this->actingAs($this->propietario)->post('/categorias', ['nombre' => 'Repuestos electrónicos', 'prefijo' => 'rep'])->assertSessionHas('exito');
        $categoria = CategoriaProducto::firstOrFail();
        $this->assertSame('REP', $categoria->prefijo);

        $this->actingAs($this->propietario)->post('/categorias', ['nombre' => 'Otra', 'prefijo' => 'REP'])->assertSessionHasErrors('prefijo');

        $datos = ['categoria_id' => $categoria->id, 'nombre' => 'Fuente 43', 'unidad' => 'unidad', 'precio_venta' => 10, 'iva_porcentaje' => 15];
        $this->actingAs($this->propietario)->post('/productos', $datos)->assertSessionHasNoErrors();
        $this->actingAs($this->propietario)->post('/productos', ['nombre' => 'Fuente 50'] + $datos)->assertSessionHasNoErrors();

        $this->assertTrue(Producto::where('codigo', 'REP-001')->exists());
        $this->assertTrue(Producto::where('codigo', 'REP-002')->exists());
    }

    public function test_sin_codigo_ni_prefijo_se_pide_el_codigo(): void
    {
        $this->actingAs($this->propietario)->post('/productos', ['nombre' => 'Algo', 'unidad' => 'unidad', 'precio_venta' => 1, 'iva_porcentaje' => 15])->assertSessionHasErrors('codigo');
    }

    public function test_una_categoria_con_productos_no_se_quita(): void
    {
        $categoria = CategoriaProducto::create(['taller_id' => $this->taller->id, 'nombre' => 'Consumibles', 'prefijo' => 'CON']);
        $this->estano->update(['categoria_id' => $categoria->id]);

        $this->actingAs($this->propietario)->delete('/categorias/'.$categoria->id)->assertSessionHasErrors('accion');
        $this->assertSame(1, CategoriaProducto::count());
    }
}
