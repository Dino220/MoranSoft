<?php

namespace Database\Seeders;

use App\Models\ChecklistItemEquipo;
use App\Models\Marca;
use App\Models\ModeloEquipo;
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

        // Modelos frecuentes por marca, para elegirlos al registrar un equipo.
        $modelos = [
            'Samsung' => ['UN32T4300', 'UN43T5300', 'UN43AU7000', 'UN50AU7000', 'UN55AU7000', 'UN55CU7000', 'QN55Q60', 'QN65Q60'],
            'LG' => ['32LM630', '43LM6300', '43UP7500', '50UP7500', '55UQ8000', '55UR7800', 'OLED55C1'],
            'Sony' => ['KDL-32R300', 'KDL-43W660', 'KD-43X80J', 'KD-50X80J', 'XR-55X90J'],
            'TCL' => ['32S65A', '43S5400', '43P635', '50P635', '55C635', '55P735'],
            'Hisense' => ['32A4H', '43A6H', '50A6H', '55A6H', '55U6H'],
            'Panasonic' => ['TC-32FS500', 'TC-43FX600', 'TC-50FX600'],
            'Philips' => ['32PHD5813', '43PFD5813', '50PUD6654', '55PUD6654'],
            'Sharp' => ['LC-32LE265', 'LC-40LE265', 'LC-50LE275'],
        ];

        foreach ($modelos as $marcaNombre => $lista) {
            $marca = Marca::query()->whereNull('taller_id')->where('nombre', $marcaNombre)->first();

            if ($marca === null) {
                continue;
            }

            foreach ($lista as $nombre) {
                ModeloEquipo::query()->firstOrCreate(
                    ['marca_id' => $marca->id, 'nombre' => $nombre],
                    ['taller_id' => null, 'tipo_equipo_id' => $televisor->id, 'activo' => true],
                );
            }
        }
    }
}
