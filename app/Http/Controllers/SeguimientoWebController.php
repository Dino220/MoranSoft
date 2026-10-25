<?php

namespace App\Http\Controllers;

use App\Models\OrdenServicio;
use Illuminate\Http\Response;

/**
 * Página a la que lleva el QR cuando el cliente lo escanea con la cámara y no tiene la app.
 * Muestra lo mismo que la consulta pública: sin precios, técnicos ni notas internas.
 */
class SeguimientoWebController extends Controller
{
    public function __invoke(string $token): Response
    {
        $orden = OrdenServicio::porCodigo($token);

        if ($orden === null) {
            return response()->view('seguimiento.publico', ['datos' => null], 404);
        }

        return response()->view('seguimiento.publico', ['datos' => SeguimientoController::datos($orden)]);
    }
}
