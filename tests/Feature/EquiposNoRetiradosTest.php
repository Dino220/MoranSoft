<?php

namespace Tests\Feature;

use App\Models\AbandonoEquipo;
use App\Models\InventarioSucursal;
use App\Models\OrdenEstado;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\EquiposNoRetirados;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquiposNoRetiradosTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $usuario;

    private Sucursal $sucursal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create();
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->usuario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);
        $this->sucursal = Sucursal::factory()->create(['taller_id' => $this->taller->id]);
    }

    private function ordenListaHace(int $dias, string $estado = OrdenServicio::ESTADO_LISTO): OrdenServicio
    {
        $orden = OrdenServicio::factory()->create(['taller_id' => $this->taller->id, 'sucursal_id' => $this->sucursal->id]);
        $orden->forceFill(['estado' => $estado])->saveQuietly();
        OrdenEstado::create(['orden_servicio_id' => $orden->id, 'estado_anterior' => 'EN_REPARACION', 'estado_nuevo' => $estado, 'usuario_id' => $this->usuario->id, 'fecha' => now()->subDays($dias)]);

        return $orden;
    }

    public function test_clasifica_vencidos_y_por_vencer_y_calcula_el_bodegaje(): void
    {
        $vencida = $this->ordenListaHace(70);          // 60 de plazo -> 10 de exceso x 0.75
        $porVencer = $this->ordenListaHace(55);
        $this->ordenListaHace(10);                      // normal: no aparece
        $sinRespuesta = $this->ordenListaHace(65, OrdenServicio::ESTADO_ESPERANDO_APROBACION);

        $filas = app(EquiposNoRetirados::class)->pendientes($this->taller)->keyBy(fn ($f) => $f['orden']->id);

        $this->assertCount(3, $filas);
        $this->assertSame('vencido', $filas[$vencida->id]['nivel']);
        $this->assertSame(10, $filas[$vencida->id]['exceso']);
        $this->assertEqualsWithDelta(7.5, $filas[$vencida->id]['bodegaje'], 0.001);
        $this->assertSame('por_vencer', $filas[$porVencer->id]['nivel']);
        $this->assertSame('vencido', $filas[$sinRespuesta->id]['nivel']);
    }

    public function test_solo_se_declara_abandonado_un_equipo_vencido(): void
    {
        $servicio = app(EquiposNoRetirados::class);

        try {
            $servicio->declarar($this->ordenListaHace(20), $this->usuario);
            $this->fail('Debió rechazar un equipo dentro del plazo.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('plazo', $e->getMessage());
        }

        $abandono = $servicio->declarar($this->ordenListaHace(75), $this->usuario);

        $this->assertSame(AbandonoEquipo::EN_BODEGA, $abandono->estado);
        $this->assertSame(75, $abandono->dias_sin_retirar);
        $this->assertEqualsWithDelta(11.25, (float) $abandono->bodegaje_adeudado, 0.001);
        $this->assertCount(0, $servicio->pendientes($this->taller), 'Un equipo ya declarado sale de la lista de pendientes.');
    }

    public function test_desarmar_ingresa_repuestos_al_inventario_y_la_baja_cierra_la_orden(): void
    {
        $servicio = app(EquiposNoRetirados::class);
        $orden = $this->ordenListaHace(80);
        $abandono = $servicio->declarar($orden, $this->usuario);
        $producto = Producto::create(['taller_id' => $this->taller->id, 'codigo' => 'FUE', 'nombre' => 'Fuente', 'unidad' => 'unidad', 'precio_venta' => 30, 'iva_porcentaje' => 15, 'activo' => true]);

        $servicio->desarmar($abandono, [['producto_id' => $producto->id, 'cantidad' => 2]], $this->usuario);

        $this->assertSame(AbandonoEquipo::DESARMADO, $abandono->fresh()->estado);
        $this->assertEqualsWithDelta(2.0, (float) InventarioSucursal::where('producto_id', $producto->id)->value('stock'), 0.001);
        $this->assertSame(1, $abandono->repuestos()->count());

        $servicio->darDeBaja($abandono->fresh(), $this->usuario, 15.5);

        $this->assertSame(AbandonoEquipo::CHATARRA, $abandono->fresh()->estado);
        $this->assertEqualsWithDelta(15.5, (float) $abandono->fresh()->valor_chatarra, 0.001);
        $this->assertSame(OrdenServicio::ESTADO_CANCELADO, $orden->fresh()->estado);
        $this->assertTrue(OrdenEstado::where('orden_servicio_id', $orden->id)->where('estado_nuevo', 'CANCELADO')->exists());
    }

    public function test_desarmar_sin_repuestos_falla_y_no_se_puede_desarmar_una_chatarra(): void
    {
        $servicio = app(EquiposNoRetirados::class);
        $abandono = $servicio->declarar($this->ordenListaHace(90), $this->usuario);

        try {
            $servicio->desarmar($abandono, [], $this->usuario);
            $this->fail('Debió exigir repuestos.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        $servicio->darDeBaja($abandono, $this->usuario);
        $this->expectException(DomainException::class);
        $servicio->darDeBaja($abandono->fresh(), $this->usuario);
    }

    public function test_la_pantalla_lista_vencidos_con_aviso_de_whatsapp_y_permite_declarar(): void
    {
        $orden = $this->ordenListaHace(70);

        $this->actingAs($this->usuario)->get(route('abandonos.index'))
            ->assertOk()->assertSee('Equipos no retirados')->assertSee($orden->numero)->assertSee('Declarar abandonado');

        $this->actingAs($this->usuario)->post(route('abandonos.declarar', $orden->id))->assertSessionHas('exito');
        $this->assertSame(1, AbandonoEquipo::count());

        $this->actingAs($this->usuario)->get(route('abandonos.index'))->assertOk()->assertSee('En bodega');
    }
}
