<?php

namespace Tests\Feature;

use App\Models\InventarioSucursal;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Services\ConsultaInventario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultaInventarioTest extends TestCase
{
    use RefreshDatabase;

    private function registro(Sucursal $sucursal, string $codigo, string $nombre, float $stock, float $minimo): void
    {
        $producto = Producto::create([
            'taller_id' => $sucursal->taller_id,
            'codigo' => $codigo,
            'nombre' => $nombre,
            'precio_venta' => 10,
            'iva_porcentaje' => 15,
        ]);

        InventarioSucursal::create([
            'taller_id' => $sucursal->taller_id,
            'sucursal_id' => $sucursal->id,
            'producto_id' => $producto->id,
            'stock' => $stock,
            'stock_minimo' => $minimo,
        ]);
    }

    private function sucursalConExistencias(): Sucursal
    {
        $taller = Taller::factory()->create();
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id]);

        $this->registro($sucursal, 'A-1', 'Cable HDMI', 20, 5);
        $this->registro($sucursal, 'B-2', 'Fuente de poder', 0, 2);
        $this->registro($sucursal, 'C-3', 'Backlight LED', 3, 3);
        $this->registro($sucursal, 'D-4', 'Tarjeta T-CON', 1, 4);

        return $sucursal;
    }

    public function test_lista_con_lo_mas_urgente_primero(): void
    {
        $sucursal = $this->sucursalConExistencias();

        $filas = (new ConsultaInventario)->porSucursal($sucursal);

        // Rojo primero, luego amarillo (por nombre) y al final verde.
        $this->assertSame(
            ['Fuente de poder', 'Backlight LED', 'Tarjeta T-CON', 'Cable HDMI'],
            $filas->pluck('nombre')->all()
        );
        $this->assertSame(['rojo', 'amarillo', 'amarillo', 'verde'], $filas->pluck('semaforo')->all());
    }

    public function test_filtra_por_color_del_semaforo(): void
    {
        $sucursal = $this->sucursalConExistencias();

        $amarillos = (new ConsultaInventario)->porSucursal($sucursal, 'amarillo');

        $this->assertSame(['Backlight LED', 'Tarjeta T-CON'], $amarillos->pluck('nombre')->all());
    }

    public function test_resumen_cuenta_cada_color(): void
    {
        $sucursal = $this->sucursalConExistencias();

        $this->assertSame(
            ['rojo' => 1, 'amarillo' => 2, 'verde' => 1],
            (new ConsultaInventario)->resumen($sucursal)
        );
    }

    public function test_no_mezcla_existencias_de_otra_sucursal(): void
    {
        $sucursal = $this->sucursalConExistencias();
        $otra = Sucursal::factory()->create(['taller_id' => $sucursal->taller_id]);
        $this->registro($otra, 'Z-9', 'Producto de otra sucursal', 50, 5);

        $this->assertCount(4, (new ConsultaInventario)->porSucursal($sucursal));
        $this->assertSame(['rojo' => 0, 'amarillo' => 0, 'verde' => 1], (new ConsultaInventario)->resumen($otra));
    }
}
