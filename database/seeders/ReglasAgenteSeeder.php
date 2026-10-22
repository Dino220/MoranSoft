<?php

namespace Database\Seeders;

use App\Models\ReglaAgente;
use App\Models\TipoEquipo;
use Illuminate\Database\Seeder;

/**
 * Base global de reglas del agente de diagnóstico para televisores. Cada taller puede agregar las suyas.
 */
class ReglasAgenteSeeder extends Seeder
{
    public function run(): void
    {
        $televisor = TipoEquipo::query()->where('nombre', 'Televisor')->whereNull('taller_id')->first();

        $reglas = [
            [
                'TV no enciende',
                ['no enciende', 'no prende', 'sin vida', 'luz piloto'],
                'Falla en la fuente de poder o en la tarjeta de alimentación.',
                'Medir los voltajes de standby y revisar condensadores hinchados y fusible en la fuente.',
                1,
            ],
            [
                'Enciende pero sin imagen',
                ['sin imagen', 'pantalla negra', 'solo sonido', 'tiene sonido'],
                'Falla del backlight (tiras LED) o del circuito de retroiluminación.',
                'Alumbrar la pantalla con una linterna para ver si hay imagen tenue y probar las tiras LED.',
                2,
            ],
            [
                'Líneas en la pantalla',
                ['lineas', 'linea vertical', 'linea horizontal', 'rayas'],
                'Falla de la tarjeta T-CON, de la cinta flexible o del panel.',
                'Revisar las conexiones de la cinta flexible y probar o reemplazar la T-CON.',
                3,
            ],
            [
                'Se apaga sola o imagen oscura',
                ['se apaga', 'se apaga sola', 'imagen oscura', 'parpadea'],
                'Backlight con tiras LED débiles o fuente que entrega mal voltaje.',
                'Medir el voltaje de las tiras LED con carga y revisar la fuente.',
                3,
            ],
            [
                'Sin sonido',
                ['sin sonido', 'sin audio', 'no se escucha', 'no tiene audio'],
                'Parlantes dañados, amplificador de audio o ajuste de salida de sonido.',
                'Probar con audífonos, revisar el ajuste de salida de audio y medir los parlantes.',
                4,
            ],
            [
                'HDMI no funciona',
                ['hdmi', 'sin señal', 'no detecta señal'],
                'Puerto HDMI dañado o falla en la tarjeta principal.',
                'Probar con otro cable y otra fuente, y revisar las soldaduras del puerto HDMI.',
                4,
            ],
            [
                'Control remoto no responde',
                ['control remoto', 'no responde el control', 'control no funciona'],
                'Baterías del control agotadas, control dañado o sensor infrarrojo del televisor.',
                'Cambiar baterías, probar el control con la cámara de un celular y revisar el sensor IR.',
                5,
            ],
            [
                'Pantalla rota o manchada',
                ['pantalla rota', 'pantalla quebrada', 'golpe', 'manchas'],
                'Panel dañado físicamente.',
                'Evaluar el costo de reemplazo del panel y cotizar antes de continuar.',
                2,
            ],
        ];

        foreach ($reglas as [$nombre, $sintomas, $causa, $accion, $prioridad]) {
            ReglaAgente::updateOrCreate(
                ['taller_id' => null, 'nombre' => $nombre],
                [
                    'tipo_equipo_id' => $televisor?->id,
                    'sintomas' => $sintomas,
                    'causa_probable' => $causa,
                    'accion_sugerida' => $accion,
                    'prioridad' => $prioridad,
                    'activo' => true,
                ],
            );
        }
    }
}
