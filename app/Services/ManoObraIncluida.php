<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\Taller;

/**
 * En el taller, al precio del repuesto ya se le suma la mano de obra: el cliente ve un solo valor
 * ("fuente de poder $60") y no el repuesto y la instalación por separado. Aquí se decide cuánto se suma:
 * lo que indique el caso de cotización, o lo del producto, o lo de su categoría.
 */
class ManoObraIncluida
{
    /** ¿El taller trabaja con la mano de obra dentro del precio del repuesto? (parámetro del taller) */
    public function activa(Taller $taller): bool
    {
        return (new ParametrosTaller)->obtener($taller, 'cotizacion_mano_obra_incluida') >= 1;
    }

    public function monto(Producto $producto, ?float $deCaso = null): float
    {
        if ($deCaso !== null) {
            return round($deCaso, 2);
        }

        if ($producto->mano_obra_incluida !== null) {
            return round((float) $producto->mano_obra_incluida, 2);
        }

        return round((float) ($producto->categoria?->mano_obra_incluida ?? 0), 2);
    }

    /**
     * @return array{base: float, mano_obra: float, total: float}
     */
    public function precio(Producto $producto, Taller $taller, ?float $deCaso = null): array
    {
        $base = round((float) $producto->precio_venta, 2);
        $manoObra = $this->activa($taller) ? $this->monto($producto, $deCaso) : 0.0;

        return ['base' => $base, 'mano_obra' => $manoObra, 'total' => round($base + $manoObra, 2)];
    }
}
