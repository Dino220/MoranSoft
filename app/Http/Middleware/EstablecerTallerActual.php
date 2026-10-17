<?php

namespace App\Http\Middleware;

use App\Support\TallerActual;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EstablecerTallerActual
{
    /**
     * Fija el taller del usuario autenticado para toda la petición.
     */
    public function handle(Request $request, Closure $next): Response
    {
        TallerActual::establecer(auth()->user()?->taller_id);

        try {
            return $next($request);
        } finally {
            TallerActual::limpiar();
        }
    }
}
