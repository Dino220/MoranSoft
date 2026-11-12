<?php

namespace Database\Seeders;

use App\Models\ReglaAgente;
use App\Models\Servicio;
use App\Models\Taller;
use Illuminate\Database\Seeder;

/**
 * Servicios más pedidos en un taller de televisores, con horas estándar y tarifa por hora,
 * y el enlace con las fallas frecuentes para sugerir un precio al cotizar.
 * El margen sale de los parámetros del taller. Los precios son un punto de partida: el propietario los ajusta.
 */
class ServiciosFrecuentesSeeder extends Seeder
{
    public function run(): void
    {
        $taller = Taller::query()->where('nombre', 'Taller Demo')->firstOrFail();

        // código => [nombre, descripción, horas estándar]
        $servicios = [
            'SRV-DIAG' => ['Revisión y diagnóstico', 'Revisión completa del equipo para encontrar la falla.', 0.5],
            'SRV-FUENTE' => ['Cambio de fuente de poder', 'Reemplazo o reparación de la fuente de alimentación.', 1.5],
            'SRV-BACKLIGHT' => ['Cambio de tiras LED (retroiluminación)', 'Reemplazo de las tiras LED del panel.', 2.5],
            'SRV-TCON' => ['Cambio de placa T-CON', 'Reemplazo de la tarjeta controladora del panel.', 1.5],
            'SRV-MAIN' => ['Cambio de placa principal', 'Reemplazo de la tarjeta principal del televisor.', 2.0],
            'SRV-AUDIO' => ['Reparación de audio', 'Revisión y cambio de parlantes o amplificador.', 1.0],
            'SRV-HDMI' => ['Reparación de puerto HDMI', 'Resoldado o cambio del puerto HDMI.', 1.5],
            'SRV-SMART' => ['Configuración de Smart TV y Wi-Fi', 'Actualización de software y conexión de red.', 1.0],
            'SRV-PANEL' => ['Cambio de panel', 'Evaluación y reemplazo del panel de pantalla.', 3.0],
            'SRV-CONTROL' => ['Revisión de sensor y control remoto', 'Prueba del control remoto y del sensor infrarrojo.', 0.5],
        ];

        foreach ($servicios as $codigo => [$nombre, $descripcion, $horas]) {
            Servicio::query()->updateOrCreate(
                ['taller_id' => $taller->id, 'codigo' => $codigo],
                ['nombre' => $nombre, 'descripcion' => $descripcion, 'horas_estandar' => $horas, 'tarifa_hora' => 10, 'activo' => true],
            );
        }

        // Qué servicio se sugiere para cada falla frecuente.
        $sugerencias = [
            'TV no enciende' => 'SRV-FUENTE',
            'Enciende pero sin imagen' => 'SRV-BACKLIGHT',
            'Líneas en la pantalla' => 'SRV-TCON',
            'Se apaga sola o imagen oscura' => 'SRV-BACKLIGHT',
            'Sin sonido' => 'SRV-AUDIO',
            'HDMI no funciona' => 'SRV-HDMI',
            'Control remoto no responde' => 'SRV-CONTROL',
            'Pantalla rota o manchada' => 'SRV-PANEL',
        ];

        foreach ($sugerencias as $regla => $codigo) {
            ReglaAgente::query()->whereNull('taller_id')->where('nombre', $regla)->update(['servicio_codigo' => $codigo]);
        }
    }
}
