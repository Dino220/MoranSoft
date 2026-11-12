<?php

namespace App\Console\Commands;

use App\Models\Cliente;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\EquiposNoRetirados;
use App\Services\Notificador;
use App\Services\Reabastecimiento;
use App\Support\TallerActual;
use Illuminate\Console\Command;

class RevisarAvisos extends Command
{
    protected $signature = 'moransoft:avisos';

    protected $description = 'Avisa a clientes sobre retiros por vencer o vencidos, y al personal sobre stock agotado y equipos vencidos';

    public function handle(Notificador $notificador, EquiposNoRetirados $noRetirados, Reabastecimiento $reabastecimiento): int
    {
        $total = 0;

        foreach (Taller::withoutGlobalScopes()->get() as $taller) {
            TallerActual::establecer($taller->id);

            try {
                $total += $this->clientes($taller, $notificador, $noRetirados);
                $total += $this->personal($taller, $notificador, $noRetirados, $reabastecimiento);
            } finally {
                TallerActual::limpiar();
            }
        }

        $this->info("Avisos creados: {$total}");

        return self::SUCCESS;
    }

    private function clientes(Taller $taller, Notificador $notificador, EquiposNoRetirados $noRetirados): int
    {
        $creados = 0;

        foreach ($noRetirados->pendientes($taller) as $fila) {
            $orden = $fila['orden'];
            $cliente = Cliente::withoutGlobalScopes()->find($orden->cliente_id);

            if ($cliente === null) {
                continue;
            }

            // Por vencer: una sola vez. Vencido: un recordatorio por semana.
            $codigo = $fila['nivel'] === 'vencido' ? 'retiro_vencido' : 'retiro_por_vencer';
            $clave = $fila['nivel'] === 'vencido' ? "retiro_vencido:{$orden->id}:".now()->format('o-W') : "retiro_por_vencer:{$orden->id}";

            if ($notificador->plantillaParaCliente($codigo, $cliente, $orden, ['dias' => $fila['dias']], $clave) !== null) {
                $creados++;
            }
        }

        return $creados;
    }

    private function personal(Taller $taller, Notificador $notificador, EquiposNoRetirados $noRetirados, Reabastecimiento $reabastecimiento): int
    {
        $creados = 0;
        $hoy = now()->format('Y-m-d');
        $vencidos = $noRetirados->pendientes($taller)->where('nivel', 'vencido')->count();
        $criticos = $reabastecimiento->resumen($reabastecimiento->pendientes($taller));
        $faltantes = $criticos['agotado'] + $criticos['alerta'];

        $personal = Usuario::withoutGlobalScopes()->where('taller_id', $taller->id)->where('activo', true)->with('rol')->get();

        foreach ($personal as $usuario) {
            if ($faltantes > 0 && ($usuario->tienePermiso('inventario.ajustar') || $usuario->tienePermiso('compras.registrar'))) {
                $texto = "{$criticos['agotado']} productos agotados y {$criticos['alerta']} en alerta. Revise «Qué falta comprar».";
                $creados += $notificador->paraUsuario($usuario, 'stock_bajo', 'Inventario por reponer', $texto, null, "stock:{$usuario->id}:{$hoy}") ? 1 : 0;
            }

            if ($vencidos > 0 && ($usuario->tienePermiso('ordenes.entregar') || $usuario->tienePermiso('inventario.ajustar'))) {
                $texto = "{$vencidos} equipos pasaron el plazo de retiro. Revise «Equipos no retirados».";
                $creados += $notificador->paraUsuario($usuario, 'equipos_vencidos', 'Equipos sin retirar', $texto, null, "vencidos:{$usuario->id}:{$hoy}") ? 1 : 0;
            }
        }

        return $creados;
    }
}
