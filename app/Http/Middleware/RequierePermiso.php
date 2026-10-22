<?php

namespace App\Http\Middleware;

use App\Models\Auditoria;
use App\Models\Usuario;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deja pasar solo a quien tenga al menos uno de los permisos indicados: permiso:ordenes.crear,ordenes.asignar.
 * Los intentos sin permiso quedan en la auditoría.
 */
class RequierePermiso
{
    public function handle(Request $request, Closure $next, string ...$codigos): Response
    {
        $usuario = $request->user();

        if (! $usuario instanceof Usuario) {
            abort(403, 'No tiene permiso para realizar esta acción.');
        }

        foreach ($codigos as $codigo) {
            if ($usuario->tienePermiso($codigo)) {
                return $next($request);
            }
        }

        Auditoria::registrar(
            'ACCESO_DENEGADO',
            $usuario,
            mb_substr('Ruta /'.$request->path().' sin el permiso: '.implode(', ', $codigos), 0, 255),
        );

        abort(403, 'No tiene permiso para realizar esta acción.');
    }
}
