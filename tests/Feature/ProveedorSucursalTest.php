<?php

namespace Tests\Feature;

use App\Models\Proveedor;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProveedorSucursalTest extends TestCase
{
    use RefreshDatabase;

    private function base(): array
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $matriz = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $norte = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $a = Proveedor::create(['taller_id' => $taller->id, 'nombre' => 'Distribuidora A']);
        $b = Proveedor::create(['taller_id' => $taller->id, 'nombre' => 'Distribuidora B']);

        return [$taller, $usuario, $matriz, $norte, $a, $b];
    }

    public function test_cada_sucursal_tiene_sus_propias_condiciones(): void
    {
        [, , $matriz, $norte, $a] = $this->base();

        $a->asignarASucursal($matriz, 'Crédito 30 días', 3);
        $a->asignarASucursal($norte, 'Contado', 7);

        $this->assertDatabaseHas('proveedor_sucursal', [
            'proveedor_id' => $a->id, 'sucursal_id' => $matriz->id,
            'condiciones_pago' => 'Crédito 30 días', 'plazo_entrega_dias' => 3,
        ]);
        $this->assertDatabaseHas('proveedor_sucursal', [
            'proveedor_id' => $a->id, 'sucursal_id' => $norte->id,
            'condiciones_pago' => 'Contado', 'plazo_entrega_dias' => 7,
        ]);
    }

    public function test_solo_un_proveedor_principal_por_sucursal(): void
    {
        [, , $matriz, , $a, $b] = $this->base();

        $a->asignarASucursal($matriz, principal: true);
        $this->assertSame($a->id, Proveedor::principalDe($matriz)?->id);

        $b->asignarASucursal($matriz, principal: true);

        $this->assertSame($b->id, Proveedor::principalDe($matriz)?->id);
        $this->assertDatabaseHas('proveedor_sucursal', ['proveedor_id' => $a->id, 'sucursal_id' => $matriz->id, 'es_principal' => false]);
    }

    public function test_reasignar_actualiza_en_lugar_de_duplicar(): void
    {
        [, , $matriz, , $a] = $this->base();

        $a->asignarASucursal($matriz, 'Contado', 5);
        $a->asignarASucursal($matriz, 'Crédito 15 días', 2);

        $this->assertSame(1, $a->sucursales()->count());
        $this->assertDatabaseHas('proveedor_sucursal', ['proveedor_id' => $a->id, 'condiciones_pago' => 'Crédito 15 días', 'plazo_entrega_dias' => 2]);
    }

    public function test_no_asigna_a_una_sucursal_de_otro_taller(): void
    {
        [, , , , $a] = $this->base();
        $ajena = Sucursal::factory()->create(['taller_id' => Taller::factory()->create()->id]);

        $this->expectException(DomainException::class);
        $a->asignarASucursal($ajena);
    }

    public function test_los_cambios_de_asignacion_quedan_auditados(): void
    {
        [, $usuario, $matriz, , $a] = $this->base();
        $this->actingAs($usuario);

        $a->asignarASucursal($matriz, 'Contado', 5);
        $a->quitarDeSucursal($matriz);

        $this->assertDatabaseHas('auditorias', [
            'tabla' => 'proveedores', 'registro_id' => $a->id, 'accion' => 'CREAR',
            'campo' => 'sucursal:'.$matriz->codigo, 'usuario_id' => $usuario->id,
        ]);
        $this->assertDatabaseHas('auditorias', [
            'tabla' => 'proveedores', 'registro_id' => $a->id, 'accion' => 'ELIMINAR',
            'campo' => 'sucursal:'.$matriz->codigo,
        ]);
        $this->assertSame(0, $a->sucursales()->count());
    }
}
