<?php

namespace App\Http\Controllers;

use App\Models\Taller;
use App\Services\Costeo;
use App\Services\ParametrosTaller;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Pantalla de parámetros del taller: los números que gobiernan precios, costos, plazos y alertas.
 */
class ParametrosWebController extends Controller
{
    /**
     * Grupos de parámetros con su etiqueta, unidad y ayuda. Tipo: 'numero' o 'opciones'.
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function grupos(): array
    {
        return [
            'Precios e impuestos' => [
                'iva_porcentaje' => ['IVA', '%', 'Impuesto que se suma a los comprobantes.'],
                'margen_servicios_porcentaje' => ['Margen por defecto de un servicio nuevo', '%', 'Ganancia sobre el costo con la que nace cada servicio.'],
                'margen_minimo_porcentaje' => ['Margen mínimo permitido', '%', 'Por debajo de costo + este margen, la cotización pide autorización.'],
                'politica_precio' => ['Política de precio', ['1' => 'Precio cerrado: el taller asume cualquier costo extra', '2' => 'Con trabajos adicionales que el cliente aprueba'], 'Cerrado: lo cotizado es lo que se cobra. Con adicionales: si aparece otra falla, se propone un trabajo extra que se suma a la orden.'],
                'cotizacion_validez_dias' => ['Validez de la cotización', 'días', 'Tiempo que se respeta el precio cotizado.'],
                'garantia_dias_defecto' => ['Garantía por defecto', 'días', 'Garantía de la reparación si no se indica otra.'],
                'cotizacion_mano_obra_incluida' => ['Mano de obra dentro del precio del repuesto', ['1' => 'Sí (como trabaja el taller)', '0' => 'No, se cobra aparte'], 'Si es Sí, la cotización muestra el repuesto con la mano de obra ya sumada.'],
            ],
            'Costeo' => [
                'metodo_costo' => ['Cómo se valora el costo de los insumos', Costeo::METODOS, 'Último costo: lo que costó la última compra. Promedio: pondera lo que hay en stock. Mayor de las últimas 3: el más prudente cuando los precios suben.'],
                'merma_porcentaje' => ['Merma de insumos', '%', 'Desperdicio normal (estaño, flux…) que se suma al costo de los insumos.'],
                'gastos_fijos_en_costo' => ['Incluir gastos fijos en el costo', ['0' => 'No', '1' => 'Sí'], 'Reparte los gastos fijos del mes (Punto de equilibrio) entre las horas de trabajo de cada servicio.'],
                'horas_productivas_mes' => ['Horas productivas del taller al mes', 'horas', 'Horas realmente facturables al mes. Divide los gastos fijos para sacar el costo por hora.'],
                'alerta_variacion_costo_porcentaje' => ['Avisar si un insumo cambia de precio más de', '%', 'Compara la última compra contra la anterior.'],
            ],
            'Inventario' => [
                'stock_minimo_defecto' => ['Stock mínimo por defecto', 'unidades', 'Mínimo con el que nace un producto nuevo.'],
                'reabastecer_aviso_porcentaje' => ['Aviso «pronto a reabastecer»', '%', 'Avisa cuando el stock está hasta este porcentaje por encima del mínimo.'],
            ],
            'Órdenes y equipos' => [
                'horas_alerta_orden_sin_cambios' => ['Alerta de orden sin movimiento', 'horas', 'Una orden sin cambios por más de este tiempo aparece en alerta.'],
                'horas_jornada_diaria' => ['Horas de la jornada diaria', 'horas', 'Sirve para estimar fechas de entrega.'],
                'dias_para_retirar' => ['Plazo para retirar el equipo', 'días', 'Pasado este plazo se cobra bodegaje y puede declararse abandonado.'],
                'bodegaje_diario' => ['Bodegaje por día', '$', 'Costo diario después del plazo de retiro.'],
            ],
        ];
    }

    public function edit(Request $request, ParametrosTaller $parametros): View
    {
        $taller = Taller::findOrFail($request->user()->taller_id);

        return view('parametros.edit', ['grupos' => self::grupos(), 'valores' => $parametros->todos($taller)]);
    }

    public function update(Request $request, ParametrosTaller $parametros): RedirectResponse
    {
        $taller = Taller::findOrFail($request->user()->taller_id);
        $claves = collect(self::grupos())->flatMap(fn ($g) => array_keys($g))->all();

        $datos = $request->validate(collect($claves)->mapWithKeys(fn ($c) => [$c => ['required', 'numeric', 'min:0', 'max:1000000']])->all());

        if (! array_key_exists((int) $datos['metodo_costo'], Costeo::METODOS)) {
            return back()->withInput()->withErrors(['metodo_costo' => 'Elija un método de costo válido.']);
        }

        try {
            foreach ($claves as $clave) {
                $parametros->establecer($taller, $clave, str_contains((string) $datos[$clave], '.') ? (float) $datos[$clave] : (int) $datos[$clave], $request->user());
            }
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['accion' => $e->getMessage()]);
        }

        return redirect()->route('parametros.edit')->with('exito', 'Parámetros guardados. Cada cambio quedó en la auditoría.');
    }
}
