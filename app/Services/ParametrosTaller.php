<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Taller;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Parámetros generales de cada taller (IVA, garantía por defecto, validez de cotizaciones...).
 * Cada taller guarda solo lo que cambió; lo demás toma el valor por defecto. Todo cambio queda auditado.
 */
class ParametrosTaller
{
    /**
     * Parámetros que existen y su valor por defecto.
     *
     * @var array<string, int|float>
     */
    public const POR_DEFECTO = [
        'iva_porcentaje' => 15,
        'garantia_dias_defecto' => 30,
        'cotizacion_validez_dias' => 7,
        'stock_minimo_defecto' => 2,
        'margen_servicios_porcentaje' => 30,
        'margen_minimo_porcentaje' => 0,
        'horas_alerta_orden_sin_cambios' => 24,
        'horas_jornada_diaria' => 8,
        'dias_para_retirar' => 60,
        'bodegaje_diario' => 0.75,
        'cotizacion_mano_obra_incluida' => 1,
        // 1 = precio cerrado (el taller asume cualquier costo extra), 2 = se pueden proponer trabajos adicionales que el cliente aprueba.
        'politica_precio' => 1,
        'reabastecer_aviso_porcentaje' => 25,
        // Costeo: 1 = último costo de compra, 2 = promedio ponderado de lo que hay en stock, 3 = el mayor de las últimas 3 compras.
        'metodo_costo' => 1,
        'merma_porcentaje' => 0,
        'gastos_fijos_en_costo' => 0,
        'horas_productivas_mes' => 120,
        'alerta_variacion_costo_porcentaje' => 10,
    ];

    /**
     * Valor de un parámetro para un taller.
     *
     * @throws DomainException
     */
    public function obtener(Taller $taller, string $clave): int|float
    {
        $this->validarClave($clave);

        return $taller->configuracion[$clave] ?? self::POR_DEFECTO[$clave];
    }

    /**
     * Todos los parámetros del taller, con el valor por defecto donde no hay uno propio.
     *
     * @return array<string, int|float>
     */
    public function todos(Taller $taller): array
    {
        return array_merge(
            self::POR_DEFECTO,
            array_intersect_key($taller->configuracion ?? [], self::POR_DEFECTO),
        );
    }

    /**
     * Cambia un parámetro y deja el valor anterior y el nuevo en la auditoría.
     *
     * @throws DomainException
     */
    public function establecer(Taller $taller, string $clave, int|float $valor, Usuario $usuario): void
    {
        $this->validarClave($clave);

        if ($valor < 0) {
            throw new DomainException('El valor del parámetro no puede ser negativo.');
        }

        if (str_ends_with($clave, '_porcentaje') && $valor > 100) {
            throw new DomainException('Un porcentaje no puede ser mayor que 100.');
        }

        $anterior = $this->obtener($taller, $clave);

        if ((float) $anterior === (float) $valor) {
            return;
        }

        $configuracion = $taller->configuracion ?? [];
        $configuracion[$clave] = $valor;

        DB::transaction(function () use ($taller, $clave, $valor, $anterior, $configuracion, $usuario) {
            $taller->update(['configuracion' => $configuracion]);

            Auditoria::create([
                'taller_id' => $taller->id,
                'usuario_id' => $usuario->id,
                'accion' => 'ACTUALIZAR',
                'tabla' => 'talleres',
                'registro_id' => $taller->id,
                'campo' => 'configuracion.'.$clave,
                'valor_anterior' => (string) $anterior,
                'valor_nuevo' => (string) $valor,
                'evento_id' => (string) Str::uuid(),
                'ip' => request()->ip(),
                'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
                'fecha' => now(),
            ]);
        });
    }

    /**
     * @throws DomainException
     */
    private function validarClave(string $clave): void
    {
        if (! array_key_exists($clave, self::POR_DEFECTO)) {
            throw new DomainException("El parámetro {$clave} no existe.");
        }
    }

    /**
     * Si el taller trabaja con precio cerrado: lo cotizado es lo que se cobra y cualquier costo extra lo asume el taller.
     */
    public function precioCerrado(Taller $taller): bool
    {
        return (int) $this->obtener($taller, 'politica_precio') !== 2;
    }

    /**
     * Nota legal al pie de la cotización según la política de precio del taller.
     */
    public function notaDePrecio(Taller $taller): string
    {
        return $this->precioCerrado($taller)
            ? 'Esta cotización es un presupuesto y no constituye factura. El precio indicado es el valor final de la reparación: no cambiará durante el trabajo.'
            : 'Esta cotización es un presupuesto y no constituye factura. El valor final puede variar si durante la reparación se encuentran fallas adicionales, que se consultarán con usted antes de continuar.';
    }
}
