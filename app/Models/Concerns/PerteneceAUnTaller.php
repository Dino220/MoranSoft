<?php

namespace App\Models\Concerns;

use App\Support\TallerActual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Filtra las consultas por el taller activo y asigna ese taller a los registros
 * nuevos. Sin taller activo (seeders, consola, inicio de sesión) no hay filtro.
 * Los catálogos que admiten base global también devuelven los registros con taller nulo.
 */
trait PerteneceAUnTaller
{
    protected static function bootPerteneceAUnTaller(): void
    {
        static::addGlobalScope('taller', function (Builder $query) {
            $tallerId = TallerActual::id();

            if ($tallerId === null) {
                return;
            }

            $modelo = $query->getModel();
            $columna = $modelo->getTable().'.taller_id';

            if ($modelo->admiteCatalogoGlobal()) {
                $query->where(function (Builder $q) use ($columna, $tallerId) {
                    $q->where($columna, $tallerId)->orWhereNull($columna);
                });

                return;
            }

            $query->where($columna, $tallerId);
        });

        static::creating(function (Model $modelo) {
            if ($modelo->taller_id === null && TallerActual::id() !== null) {
                $modelo->taller_id = TallerActual::id();
            }
        });
    }

    /**
     * Indica si el modelo admite registros globales (taller_id nulo) visibles para todos los talleres.
     */
    public function admiteCatalogoGlobal(): bool
    {
        return false;
    }
}
