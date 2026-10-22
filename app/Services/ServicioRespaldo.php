<?php

namespace App\Services;

use App\Models\Respaldo;
use App\Models\Usuario;
use Closure;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Respaldos de la base de datos: genera el volcado, calcula su huella (SHA-256)
 * para poder verificarlo después y depura los respaldos antiguos.
 */
class ServicioRespaldo
{
    /** @var Closure(string): void */
    private Closure $volcador;

    /**
     * @param  Closure(string): void|null  $volcador  Recibe la ruta destino y escribe el volcado.
     *                                                Por defecto usa mysqldump; se inyecta en las pruebas.
     */
    public function __construct(?Closure $volcador = null)
    {
        $this->volcador = $volcador ?? fn (string $destino) => $this->volcarConMysqldump($destino);
    }

    public function ejecutar(?Usuario $usuario = null): Respaldo
    {
        $carpeta = rtrim((string) config('moransoft.respaldos.ruta'), '/\\');
        $ruta = $carpeta.DIRECTORY_SEPARATOR.'moransoft-'.now()->format('Ymd-His').'.sql';

        try {
            if (! is_dir($carpeta) && ! mkdir($carpeta, 0775, true) && ! is_dir($carpeta)) {
                throw new RuntimeException("No se pudo crear la carpeta de respaldos: {$carpeta}");
            }

            ($this->volcador)($ruta);

            if (! is_file($ruta) || filesize($ruta) === 0) {
                throw new RuntimeException('El volcado quedó vacío o no se generó.');
            }

            return Respaldo::create([
                'archivo' => $ruta,
                'tamano_bytes' => filesize($ruta),
                'sha256' => hash_file('sha256', $ruta),
                'estado' => Respaldo::EXITOSO,
                'usuario_id' => $usuario?->id,
            ]);
        } catch (Throwable $e) {
            if (is_file($ruta)) {
                @unlink($ruta);
            }

            return Respaldo::create([
                'estado' => Respaldo::FALLIDO,
                'mensaje' => mb_substr($e->getMessage(), 0, 1000),
                'usuario_id' => $usuario?->id,
            ]);
        }
    }

    /** Comprueba que el archivo siga existiendo y no haya cambiado desde que se generó. */
    public function verificar(Respaldo $respaldo): bool
    {
        if ($respaldo->estado !== Respaldo::EXITOSO || ! $respaldo->archivo || ! is_file($respaldo->archivo)) {
            return false;
        }

        return hash_equals((string) $respaldo->sha256, hash_file('sha256', $respaldo->archivo));
    }

    /**
     * Elimina los respaldos con más de $dias días, conservando siempre el último exitoso.
     *
     * @return int Cantidad de respaldos depurados
     */
    public function depurar(?int $dias = null): int
    {
        $dias ??= (int) config('moransoft.respaldos.retencion_dias');
        $ultimo = Respaldo::query()->where('estado', Respaldo::EXITOSO)->latest('id')->value('id');

        $antiguos = Respaldo::query()
            ->where('created_at', '<', now()->subDays($dias))
            ->when($ultimo, fn ($q) => $q->where('id', '!=', $ultimo))
            ->get();

        foreach ($antiguos as $respaldo) {
            if ($respaldo->archivo && is_file($respaldo->archivo)) {
                @unlink($respaldo->archivo);
            }
            $respaldo->delete();
        }

        return $antiguos->count();
    }

    private function volcarConMysqldump(string $destino): void
    {
        $conexion = config('database.connections.'.config('database.default'));

        if (($conexion['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException('El respaldo con mysqldump solo está disponible con MySQL.');
        }

        $proceso = new Process([
            (string) config('moransoft.respaldos.mysqldump'),
            '--host='.$conexion['host'],
            '--port='.$conexion['port'],
            '--user='.$conexion['username'],
            '--single-transaction',
            '--routines',
            '--result-file='.$destino,
            $conexion['database'],
        ], null, ['MYSQL_PWD' => (string) ($conexion['password'] ?? '')]);

        $proceso->setTimeout(600);
        $proceso->run();

        if (! $proceso->isSuccessful()) {
            throw new RuntimeException('mysqldump falló: '.trim($proceso->getErrorOutput()));
        }
    }
}
