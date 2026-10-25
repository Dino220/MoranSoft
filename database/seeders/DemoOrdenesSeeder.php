<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\OrdenServicio;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

/**
 * Datos de ejemplo para probar la app móvil: un cliente con dos órdenes en distinto avance.
 * No forma parte de DatabaseSeeder. Se ejecuta a propósito:
 *   php artisan db:seed --class=DemoOrdenesSeeder
 * Muestra en pantalla los códigos de seguimiento.
 */
class DemoOrdenesSeeder extends Seeder
{
    public function run(): void
    {
        $taller = Taller::query()->where('nombre', 'Taller Demo')->firstOrFail();
        $sucursal = Sucursal::query()->where('taller_id', $taller->id)->where('codigo', 'MAT')->firstOrFail();
        $usuario = Usuario::query()->where('email', 'propietario@moransoft.test')->firstOrFail();

        $cliente = Cliente::query()->updateOrCreate(
            ['taller_id' => $taller->id, 'identificacion' => '0911111111'],
            [
                'tipo_identificacion' => 'cedula',
                'nombres' => 'Cliente',
                'apellidos' => 'De Prueba',
                'celular' => '0990000000',
                'email' => 'cliente.prueba@moransoft.test',
                'activo' => true,
            ],
        );

        $ordenes = [];
        foreach ([
            ['falla' => 'No enciende, solo parpadea la luz roja', 'estados' => []],
            ['falla' => 'Imagen con líneas verticales', 'estados' => [OrdenServicio::ESTADO_EN_DIAGNOSTICO, OrdenServicio::ESTADO_EN_REPARACION]],
        ] as $caso) {
            $equipo = Equipo::factory()->create(['taller_id' => $taller->id, 'cliente_id' => $cliente->id]);

            $orden = OrdenServicio::query()->create([
                'taller_id' => $taller->id,
                'sucursal_id' => $sucursal->id,
                'cliente_id' => $cliente->id,
                'equipo_id' => $equipo->id,
                'tipo_servicio' => 'reparacion',
                'prioridad' => 'normal',
                'falla_reportada' => $caso['falla'],
                'garantia_tipo' => 'sin_garantia',
                'recibido_por_usuario_id' => $usuario->id,
            ]);

            foreach ($caso['estados'] as $estado) {
                $orden->cambiarEstado($estado, $usuario, 'Dato de ejemplo');
            }

            $ordenes[] = $orden->fresh();
        }

        $this->command?->info('Órdenes de ejemplo creadas. Código corto y código largo (el del QR):');
        foreach ($ordenes as $orden) {
            $this->command?->line("  {$orden->numero} ({$orden->estado}): {$orden->codigoCortoLegible()}  {$orden->token_seguimiento}");
        }
    }
}
