<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Models\Taller;
use App\Services\Reabastecimiento;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ReabastecimientoWebController extends Controller
{
    public function index(Request $request, Reabastecimiento $servicio): View
    {
        $sucursalId = $request->integer('sucursal') ?: null;
        $estado = in_array($request->query('estado'), ['agotado', 'alerta', 'pronto'], true) ? $request->query('estado') : null;

        $pendientes = $servicio->pendientes(Taller::findOrFail($request->user()->taller_id), $sucursalId);
        $resumen = $servicio->resumen($pendientes);
        $grupos = $servicio->porProveedor($estado ? $pendientes->where('estado', $estado) : $pendientes);

        return view('reabastecimiento.index', [
            'grupos' => $grupos,
            'resumen' => $resumen,
            'estado' => $estado,
            'sucursalId' => $sucursalId,
            'sucursales' => Sucursal::query()->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }
}
