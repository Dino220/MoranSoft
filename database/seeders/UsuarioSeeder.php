<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Creates the owner account with fictitious data for development.
     * Replace the data and the password before deploying.
     */
    public function run(): void
    {
        $taller = Taller::query()->where('nombre', 'Taller Demo')->firstOrFail();
        $rolPropietario = Rol::query()->where('nombre', 'PROPIETARIO')->whereNull('taller_id')->firstOrFail();
        $sucursalMatriz = Sucursal::query()->where('taller_id', $taller->id)->where('codigo', 'MAT')->firstOrFail();

        $propietario = Usuario::updateOrCreate(
            ['email' => 'propietario@moransoft.test'],
            [
                'taller_id' => $taller->id,
                'rol_id' => $rolPropietario->id,
                'cedula' => '0900000000',
                'nombres' => 'Propietario',
                'apellidos' => 'Demo',
                'telefono' => null,
                'password' => 'Cambiar123!',
                'especialidad' => null,
                'costo_hora' => null,
                'activo' => true,
            ],
        );

        $propietario->sucursales()->syncWithoutDetaching([
            $sucursalMatriz->id => ['es_principal' => true],
        ]);
    }
}
