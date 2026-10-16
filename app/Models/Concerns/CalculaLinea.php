<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Calcula subtotal, IVA y total de una línea (cantidad x precio - descuento, más IVA).
 */
trait CalculaLinea
{
    protected static function bootCalculaLinea(): void
    {
        static::saving(function (Model $linea) {
            $bruto = round((float) $linea->cantidad * (float) $linea->precio_unitario, 2);
            $subtotal = round($bruto - (float) $linea->descuento, 2);
            $iva = round($subtotal * ((float) $linea->iva_porcentaje / 100), 2);

            $linea->subtotal = $subtotal;
            $linea->iva = $iva;
            $linea->total = round($subtotal + $iva, 2);
        });
    }
}
