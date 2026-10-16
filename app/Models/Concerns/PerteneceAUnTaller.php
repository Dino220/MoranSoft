<?php

namespace App\Models\Concerns;

use App\Support\TallerActual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Filtra las consultas por el taller activo y asigna ese taller a los registros
 * nuevos. Sin taller activo (seeders, consola, inicio de sesión) no hay filtro.
 */
trait PerteneceAUnTaller
{
    protected static function bootPerteneceAUnTaller(): void
    {
        static::addGlobalScope('taller', function (Builder $query) {
            if (TallerActual::id() !== null) {
                $query->where($query->getModel()->getTable().'.taller_id', TallerActual::id());
            }
        });

        static::creating(function (Model $modelo) {
            if ($modelo->taller_id === null && TallerActual::id() !== null) {
                $modelo->taller_id = TallerActual::id();
            }
        });
    }
}
