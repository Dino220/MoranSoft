<?php

namespace Tests\Feature;

use App\Models\OrdenDetalle;
use App\Models\OrdenServicio;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\ParametrosTaller;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprobanteFormatoTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_comprobante_trae_sedes_detalle_totales_y_condiciones_del_taller(): void
    {
        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $taller = Taller::factory()->create(['nombre' => 'Taller Prueba']);
        $rolP = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id, 'rol_id' => $rolP]);
        $orden = OrdenServicio::factory()->create(['taller_id' => $taller->id, 'recibido_por_usuario_id' => $usuario->id]);
        Sucursal::factory()->create(['taller_id' => $taller->id, 'nombre' => 'Sucursal Norte', 'es_matriz' => false, 'activo' => true]);

        OrdenDetalle::create(['taller_id' => $taller->id, 'orden_servicio_id' => $orden->id, 'tipo' => 'mano_obra', 'descripcion' => 'Cambio de fuente', 'cantidad' => 1, 'precio_unitario' => 40, 'descuento' => 0, 'iva_porcentaje' => 15]);
        OrdenDetalle::create(['taller_id' => $taller->id, 'orden_servicio_id' => $orden->id, 'tipo' => 'otro', 'descripcion' => 'Insumo: Estaño', 'cantidad' => 20, 'precio_unitario' => 0, 'descuento' => 0, 'iva_porcentaje' => 0]);

        (new ParametrosTaller)->establecer($taller, 'bodegaje_diario', 1.5, $usuario);
        (new ParametrosTaller)->establecer($taller, 'dias_para_retirar', 45, $usuario);

        $this->actingAs($usuario)->get(route('ordenes.comprobante', $orden->id))
            ->assertOk()
            ->assertSee('Taller Prueba')
            ->assertSee('Sucursal Norte')
            ->assertSee('Cambio de fuente')
            ->assertDontSee('Insumo: Estaño')
            ->assertSee('$40.00')
            ->assertSee('Total a pagar')
            ->assertSee('Abono')
            ->assertSee('Saldo')
            ->assertSee('antes de 45 días')
            ->assertSee('$1.50 por día')
            ->assertSee('Entrega (cliente)')
            ->assertSee('Retira');
    }
}
