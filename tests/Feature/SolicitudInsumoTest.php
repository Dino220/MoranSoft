<?php

namespace Tests\Feature;

use App\Models\InsumoBase;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\SolicitudInsumo;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SolicitudInsumoTest extends TestCase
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
        InsumoBase::create(['taller_id' => $this->taller->id, 'producto_id' => $this->estano->id, 'cantidad' => 20]);
    }

    private function pedir(float $cantidad = 50, string $motivo = 'La placa tiene muchas sueldas frías'): void
    {
        $this->actingAs($this->tecnico)->post('/ordenes/'.$this->orden->id.'/solicitudes-insumo', [
            'producto_id' => $this->estano->id, 'cantidad_solicitada' => $cantidad, 'motivo' => $motivo,
        ])->assertSessionHasNoErrors();
    }

    public function test_el_tecnico_ve_los_insumos_definidos_y_puede_pedir_un_cambio(): void
    {
        $this->actingAs($this->tecnico)->get('/ordenes/'.$this->orden->id)
            ->assertOk()->assertSee('Insumos definidos para esta reparación')->assertSee('Estaño')->assertSee('Pedir un cambio');

        $this->pedir();

        $s = SolicitudInsumo::firstOrFail();
        $this->assertSame(SolicitudInsumo::PENDIENTE, $s->estado);
        $this->assertSame('20.00', (string) $s->cantidad_prevista);
        $this->assertSame('50.00', (string) $s->cantidad_solicitada);
    }

    public function test_el_motivo_es_obligatorio(): void
    {
        $this->actingAs($this->tecnico)->post('/ordenes/'.$this->orden->id.'/solicitudes-insumo', [
            'producto_id' => $this->estano->id, 'cantidad_solicitada' => 30,
        ])->assertSessionHasErrors('motivo');
    }

    public function test_el_tecnico_no_puede_aprobar_su_propio_pedido(): void
    {
        $this->pedir();

        $this->actingAs($this->tecnico)->post('/solicitudes-insumo/'.SolicitudInsumo::firstOrFail()->id.'/aprobar')->assertForbidden();
        $this->assertSame(SolicitudInsumo::PENDIENTE, SolicitudInsumo::firstOrFail()->estado);
    }

    public function test_al_aprobar_rige_solo_para_esa_orden_y_la_lista_base_no_cambia(): void
    {
        $this->pedir(50);
        $s = SolicitudInsumo::firstOrFail();

        $this->actingAs($this->propietario)->get('/insumos-base')->assertOk()->assertSee('Cambios pedidos por los técnicos');
        $this->actingAs($this->propietario)->post('/solicitudes-insumo/'.$s->id.'/aprobar', ['nota_resolucion' => 'Ok, esa placa lo pide'])->assertSessionHas('exito');

        $this->assertSame(SolicitudInsumo::APROBADA, $s->fresh()->estado);
        $this->assertSame($this->propietario->id, $s->fresh()->resuelta_por_id);
        $this->assertSame('20.00', (string) InsumoBase::firstOrFail()->cantidad);

        $this->actingAs($this->tecnico)->get('/ordenes/'.$this->orden->id)->assertSee('Ajustado');
    }

    public function test_una_solicitud_resuelta_no_se_resuelve_dos_veces(): void
    {
        $this->pedir();
        $s = SolicitudInsumo::firstOrFail();

        $this->actingAs($this->propietario)->post('/solicitudes-insumo/'.$s->id.'/rechazar')->assertSessionHas('exito');
        $this->actingAs($this->propietario)->post('/solicitudes-insumo/'.$s->id.'/aprobar')->assertSessionHasErrors('accion');
        $this->assertSame(SolicitudInsumo::RECHAZADA, $s->fresh()->estado);
    }
}
