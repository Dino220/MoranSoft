<?php

namespace App\Console\Commands;

use App\Models\Respaldo;
use App\Services\ServicioRespaldo;
use Illuminate\Console\Command;

class RespaldarBaseDeDatos extends Command
{
    protected $signature = 'moransoft:respaldo {--sin-depurar : No elimina los respaldos antiguos}';

    protected $description = 'Genera un respaldo de la base de datos, lo verifica y depura los antiguos';

    public function handle(ServicioRespaldo $servicio): int
    {
        $respaldo = $servicio->ejecutar();

        if ($respaldo->estado !== Respaldo::EXITOSO) {
            $this->error('Respaldo fallido: '.$respaldo->mensaje);

            return self::FAILURE;
        }

        if (! $servicio->verificar($respaldo)) {
            $this->error('El respaldo se generó pero no pasó la verificación.');

            return self::FAILURE;
        }

        $this->info("Respaldo creado: {$respaldo->archivo} ({$respaldo->tamano_bytes} bytes)");

        if (! $this->option('sin-depurar')) {
            $this->line('Respaldos antiguos depurados: '.$servicio->depurar());
        }

        return self::SUCCESS;
    }
}
