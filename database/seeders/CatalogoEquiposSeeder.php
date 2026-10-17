<?php

namespace Database\Seeders;

use App\Models\ChecklistItemEquipo;
use App\Models\Marca;
use App\Models\TipoEquipo;
use Illuminate\Database\Seeder;

class CatalogoEquiposSeeder extends Seeder
{
    /**
     * Catálogo base global (taller nulo) compartido por todos los talleres.
     */
    public function run(): void
    {
        foreach (['Televisor', 'Monitor', 'Equipo de audio', 'Otro'] as $nombre) {
            TipoEquipo::query()->firstOrCreate(['taller_id' => null, 'nombre' => $nombre], ['activo' => true]);
        }

        foreach (['Samsung', 'LG', 'Sony', 'TCL', 'Hisense', 'Panasonic', 'Philips', 'Sharp'] as $nombre) {
            Marca::query()->firstOrCreate(['taller_id' => null, 'nombre' => $nombre], ['activo' => true]);
        }

        $televisor = TipoEquipo::query()->whereNull('taller_id')->where('nombre', 'Televisor')->firstOrFail();

        foreach (['Control remoto', 'Cable de poder', 'Soporte de pared', 'Cable HDMI'] as $nombre) {
            ChecklistItemEquipo::query()->firstOrCreate(
                ['tipo_equipo_id' => $televisor->id, 'nombre' => $nombre],
                ['taller_id' => null, 'activo' => true],
            );
        }
    }
}
