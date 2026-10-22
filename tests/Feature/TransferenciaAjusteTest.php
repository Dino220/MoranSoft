<?php

namespace Tests\Feature;

use App\Models\InventarioLote;
use App\Models\InventarioSucursal;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\TransferenciaInventario;
use App\Models\Usuario;
use App\Services\Inventario;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class TransferenciaAjusteTest extends TestCase
{
    use RefreshDatabase;

    private function base(): array
    {
        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $matriz = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $norte = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $producto = Producto::create([
            'taller_id' => $taller->id,
            'codigo' => 'FTE-32',
            'nombre' => 'Fuente de poder 32 pulgadas',
            'precio_venta' => 25,
            'iva_porcentaje' => 15,
        ]);

        return [$taller, $usuario, $matriz, $norte, $producto];
    }

    private function stock(Sucursal $sucursal, Producto $producto): float
    {
        return (float) InventarioSucursal::withoutGlobalScopes()
            ->where('sucursal_id', $sucursal->id)
            ->where('producto_id', $producto->id)
            ->value('stock');
    }

    private function assertRechaza(callable $accion): void
    {
        try {
            $accion();
        } catch (DomainException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Se esperaba una DomainException.');
    }

    public function test_transferencia_mueve_stock_y_conserva_costo_y_proveedor_por_lote(): void
    {
        [$taller, $usuario, $matriz, $norte, $producto] = $this->base();
        $proveedor = Proveedor::create(['taller_id' => $taller->id, 'nombre' => 'Distribuidora Norte']);
        $inventario = new Inventario;

        $inventario->registrarEntrada($matriz, $producto, 2, 5.00, $proveedor, 'FAC-A', $usuario);
        $inventario->registrarEntrada($matriz, $producto, 3, 9.00, $proveedor, 'FAC-B', $usuario);

        $transferencia = $inventario->transferir($matriz, $norte, $producto, 3, $usuario, 'Reposición');

        $this->assertSame(2.0, $this->stock($matriz, $producto));
        $this->assertSame(3.0, $this->stock($norte, $producto));

        // Salen 2 del lote A (a 5) y 1 del lote B (a 9); llegan como dos lotes con el mismo costo y proveedor.
        $lotes = InventarioLote::withoutGlobalScopes()->where('sucursal_id', $norte->id)->orderBy('id')->get();
        $this->assertSame([5.0, 9.0], $lotes->map(fn ($l) => (float) $l->costo_unitario)->all());
        $this->assertSame([2.0, 1.0], $lotes->map(fn ($l) => (float) $l->cantidad_inicial)->all());
        $this->assertEquals([$proveedor->id, $proveedor->id], $lotes->pluck('proveedor_id')->all());
        $this->assertSame(['FAC-A', 'FAC-B'], $lotes->pluck('referencia_compra')->all());

        $this->assertSame(2, MovimientoInventario::withoutGlobalScopes()
            ->where('referencia_tipo', 'transferencia')->where('referencia_id', $transferencia->id)->where('tipo', 'salida')->count());
        $this->assertSame(2, MovimientoInventario::withoutGlobalScopes()
            ->where('referencia_tipo', 'transferencia')->where('referencia_id', $transferencia->id)->where('tipo', 'entrada')->count());
    }

    public function test_transferencia_sin_stock_suficiente_se_rechaza_y_no_cambia_nada(): void
    {
        [, $usuario, $matriz, $norte, $producto] = $this->base();
        $inventario = new Inventario;
        $inventario->registrarEntrada($matriz, $producto, 1, 5.00, null, null, $usuario);

        $this->assertRechaza(fn () => $inventario->transferir($matriz, $norte, $producto, 4, $usuario));

        $this->assertSame(1.0, $this->stock($matriz, $producto));
        $this->assertSame(0, TransferenciaInventario::withoutGlobalScopes()->count());
    }

    public function test_reglas_de_la_transferencia(): void
    {
        [, $usuario, $matriz, $norte, $producto] = $this->base();
        $inventario = new Inventario;
        $inventario->registrarEntrada($matriz, $producto, 5, 5.00, null, null, $usuario);

        $this->assertRechaza(fn () => $inventario->transferir($matriz, $norte, $producto, 0, $usuario));
        $this->assertRechaza(fn () => $inventario->transferir($matriz, $matriz, $producto, 1, $usuario));

        $otroTaller = Taller::factory()->create();
        $ajena = Sucursal::factory()->create(['taller_id' => $otroTaller->id]);
        $this->assertRechaza(fn () => $inventario->transferir($matriz, $ajena, $producto, 1, $usuario));

        $this->assertSame(5.0, $this->stock($matriz, $producto));
    }

    public function test_las_transferencias_son_de_solo_escritura(): void
    {
        [, $usuario, $matriz, $norte, $producto] = $this->base();
        $inventario = new Inventario;
        $inventario->registrarEntrada($matriz, $producto, 2, 5.00, null, null, $usuario);
        $transferencia = $inventario->transferir($matriz, $norte, $producto, 1, $usuario);

        $this->expectException(LogicException::class);
        $transferencia->update(['cantidad' => 2]);
    }

    public function test_ajuste_al_alza_crea_lote_y_deja_rastro(): void
    {
        [, $usuario, $matriz, , $producto] = $this->base();
        $inventario = new Inventario;
        $inventario->registrarEntrada($matriz, $producto, 2, 5.00, null, null, $usuario);

        $diferencia = $inventario->ajustar($matriz, $producto, 5, $usuario, 'Conteo físico de octubre', 6.00);

        $this->assertSame(3.0, $diferencia);
        $this->assertSame(5.0, $this->stock($matriz, $producto));
        $this->assertDatabaseHas('movimientos_inventario', [
            'tipo' => 'ajuste',
            'cantidad' => 3,
            'saldo_resultante' => 5,
            'motivo' => 'Conteo físico de octubre',
            'usuario_id' => $usuario->id,
        ]);
        $this->assertDatabaseHas('inventario_lotes', [
            'referencia_compra' => 'AJUSTE',
            'cantidad_disponible' => 3,
            'costo_unitario' => 6,
        ]);
    }

    public function test_ajuste_a_la_baja_descuenta_por_fifo_con_cantidad_negativa(): void
    {
        [, $usuario, $matriz, , $producto] = $this->base();
        $inventario = new Inventario;
        $inventario->registrarEntrada($matriz, $producto, 2, 5.00, null, 'FAC-A', $usuario);
        $inventario->registrarEntrada($matriz, $producto, 3, 9.00, null, 'FAC-B', $usuario);

        $diferencia = $inventario->ajustar($matriz, $producto, 2, $usuario, 'Pieza dañada en bodega');

        $this->assertSame(-3.0, $diferencia);
        $this->assertSame(2.0, $this->stock($matriz, $producto));

        // Se agota el lote más antiguo (2) y se toma 1 del siguiente.
        $ajustes = MovimientoInventario::withoutGlobalScopes()->where('tipo', 'ajuste')->orderBy('id')->get();
        $this->assertSame([-2.0, -1.0], $ajustes->map(fn ($m) => (float) $m->cantidad)->all());
        $this->assertSame([5.0, 9.0], $ajustes->map(fn ($m) => (float) $m->costo_unitario)->all());
    }

    public function test_reglas_del_ajuste(): void
    {
        [, $usuario, $matriz, , $producto] = $this->base();
        $inventario = new Inventario;

        // Sin motivo
        $this->assertRechaza(fn () => $inventario->ajustar($matriz, $producto, 1, $usuario, '  ', 5.00));
        // Cantidad negativa
        $this->assertRechaza(fn () => $inventario->ajustar($matriz, $producto, -1, $usuario, 'Error'));
        // Al alza sin costo y sin compras previas
        $this->assertRechaza(fn () => $inventario->ajustar($matriz, $producto, 3, $usuario, 'Conteo'));

        // Sin diferencia no se crea ningún movimiento
        $this->assertSame(0.0, $inventario->ajustar($matriz, $producto, 0, $usuario, 'Conteo'));
        $this->assertSame(0, MovimientoInventario::withoutGlobalScopes()->where('tipo', 'ajuste')->count());
    }
}
