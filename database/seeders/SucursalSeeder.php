<?php

namespace Database\Seeders;

use App\Models\Sucursal;
use Illuminate\Database\Seeder;

class SucursalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Sucursal::updateOrCreate(
            ['codigo' => 'MAT'],
            [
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
