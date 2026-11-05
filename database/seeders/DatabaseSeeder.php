<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            TallerSeeder::class,
            CatalogoEquiposSeeder::class,
            ReglasAgenteSeeder::class,
            PermisoSeeder::class,
            RolSeeder::class,
            SucursalSeeder::class,
            UsuarioSeeder::class,
            ServiciosFrecuentesSeeder::class,
        ]);
    }
}
