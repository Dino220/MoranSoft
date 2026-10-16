<?php

namespace Database\Seeders;

use App\Models\Sucursal;
use App\Models\Taller;
use Illuminate\Database\Seeder;

class SucursalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $taller = Taller::query()->where('nombre', 'Taller Demo')->firstOrFail();

        Sucursal::updateOrCreate(
            ['taller_id' => $taller->id, 'codigo' => 'MAT'],
            [
                'taller_id' => $taller->id,
                'nombre' => 'Matriz Demo',
                'direccion' => 'Guayaquil, Guayas (dato de prueba)',
                'telefono' => null,
                'email' => null,
                'es_matriz' => true,
                'activo' => true,
            ],
        );
    }
}
