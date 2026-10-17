<?php

namespace Database\Seeders;

use App\Models\Taller;
use Illuminate\Database\Seeder;

class TallerSeeder extends Seeder
{
    /**
     * Creates the demo workshop. Replace its data with the real one before deploying.
     */
    public function run(): void
    {
        Taller::updateOrCreate(
            ['nombre' => 'Taller Demo'],
            [
                'ruc' => '0000000000001',
                'razon_social' => 'Taller Demo (dato de prueba)',
                'direccion' => 'Guayaquil, Guayas (dato de prueba)',
                'telefono' => null,
                'email' => null,
                'moneda' => 'USD',
                'configuracion' => ['iva_porcentaje' => 15],
                'activo' => true,
            ],
        );
    }
}
