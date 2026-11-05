<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * El taller tiene varias sucursales. Las pantallas de consulta muestran todas por defecto
 * y se pueden acotar a una con ?sucursal=ID.
 */
trait FiltraPorSucursal
{
    /**
     * Sucursal elegida en el filtro, o null para ver todas. Ignora ids que no son del taller.
     */
    protected function sucursalElegida(Request $request): ?int
    {
        $id = $request->integer('sucursal');

        return $id > 0 && Sucursal::query()->whereKey($id)->exists() ? $id : null;
    }

    /**
     * @return Collection<int, Sucursal>
     */
    protected function sucursalesParaFiltro(): Collection
    {
        return Sucursal::query()->orderByDesc('es_matriz')->orderBy('nombre')->get(['id', 'nombre', 'es_matriz']);
    }
}
