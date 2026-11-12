<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\OrdenServicio;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\CodigoQr;
use App\Services\ParametrosTaller;
use Illuminate\Contracts\View\View;

/**
 * Comprobante de ingreso que se entrega al cliente al dejar el equipo. Lleva el QR de seguimiento y el código corto.
 * Es un documento interno del taller, no una factura.
 */
class ComprobanteController extends Controller
{
    public function __invoke(int $id): View
    {
        $orden = OrdenServicio::query()
            ->with(['cliente', 'sucursal', 'equipo.modelo.marca', 'equipo.modelo.tipoEquipo'])
            ->findOrFail($id);

        Auditoria::registrarCambio($orden, 'IMPRIMIR_COMPROBANTE', null, null, null, null);

        $enlace = route('seguimiento.publico', ['token' => $orden->token_seguimiento]);

        $taller = Taller::query()->findOrFail($orden->taller_id);
        $parametros = new ParametrosTaller;

        return view('comprobantes.ingreso', [
            'orden' => $orden,
            'taller' => $taller,
            'sucursales' => Sucursal::withoutGlobalScopes()->where('taller_id', $taller->id)->where('activo', true)
                ->orderByDesc('es_matriz')->orderBy('nombre')->get(),
            'registradoPor' => Usuario::withoutGlobalScopes()->find($orden->recibido_por_usuario_id),
            // Solo lo que se cobra: los insumos internos (sin precio) no se le muestran al cliente.
            'lineas' => $orden->detalles()->where('precio_unitario', '>', 0)->orderBy('id')->get(),
            'abono' => $orden->pagado(),
            'condiciones' => [
                'dias_retiro' => (int) $parametros->obtener($taller, 'dias_para_retirar'),
                'bodegaje' => (float) $parametros->obtener($taller, 'bodegaje_diario'),
                'garantia_dias' => (int) $parametros->obtener($taller, 'garantia_dias_defecto'),
            ],
            'qr' => CodigoQr::svg($enlace, 200),
            'enlace' => $enlace,
        ]);
    }
}
