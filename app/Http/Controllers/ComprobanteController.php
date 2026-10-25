<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\OrdenServicio;
use App\Models\Taller;
use App\Services\CodigoQr;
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

        return view('comprobantes.ingreso', [
            'orden' => $orden,
            'taller' => Taller::query()->find($orden->taller_id),
            'qr' => CodigoQr::svg($enlace, 200),
            'enlace' => $enlace,
        ]);
    }
}
