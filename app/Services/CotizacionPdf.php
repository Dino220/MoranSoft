<?php

namespace App\Services;

use App\Models\Cotizacion;
use App\Models\Taller;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use RuntimeException;

/**
 * Documento de la cotización para el cliente: PDF para descargar y mandar por WhatsApp.
 * Nunca muestra costos ni ganancia: el ajuste de ganancia se reparte dentro de los precios de las líneas.
 * El PDF lo arma la librería dompdf (composer require dompdf/dompdf).
 */
class CotizacionPdf
{
    public function disponible(): bool
    {
        return class_exists(Dompdf::class);
    }

    /**
     * Líneas con el ajuste ya incluido en sus precios; la suma coincide con el subtotal de la cotización.
     *
     * @return array<int, array{descripcion: string, cantidad: float, unitario: float, subtotal: float, iva_porcentaje: float}>
     */
    public function lineas(Cotizacion $cotizacion): array
    {
        $base = (float) $cotizacion->detalles->sum('subtotal');
        $factor = $base > 0 ? ((float) $cotizacion->subtotal) / $base : 1.0;

        $lineas = $cotizacion->detalles->map(fn ($d) => [
            'descripcion' => (string) $d->descripcion,
            'cantidad' => (float) $d->cantidad,
            'subtotal' => round((float) $d->subtotal * $factor, 2),
            'iva_porcentaje' => (float) $d->iva_porcentaje,
        ])->values()->all();

        // La diferencia de redondeo se absorbe en la última línea para que la suma sea exacta.
        if ($lineas !== []) {
            $diferencia = round((float) $cotizacion->subtotal - array_sum(array_column($lineas, 'subtotal')), 2);
            $lineas[count($lineas) - 1]['subtotal'] = round($lineas[count($lineas) - 1]['subtotal'] + $diferencia, 2);
        }

        foreach ($lineas as &$linea) {
            $linea['unitario'] = $linea['cantidad'] > 0 ? round($linea['subtotal'] / $linea['cantidad'], 2) : 0.0;
        }
        unset($linea);

        return $lineas;
    }

    /**
     * Subtotales e IVA por tarifa, a partir de las líneas del cliente.
     *
     * @param  array<int, array<string, mixed>>  $lineas
     * @return array{subtotales: array<string, float>, ivas: array<string, float>, total: float}
     */
    public function totales(array $lineas): array
    {
        $subtotales = ['15' => 0.0, '5' => 0.0, '0' => 0.0];
        $ivas = ['15' => 0.0, '5' => 0.0];

        foreach ($lineas as $l) {
            $tarifa = rtrim(rtrim(number_format((float) $l['iva_porcentaje'], 2, '.', ''), '0'), '.') ?: '0';
            $subtotales[$tarifa] = round(($subtotales[$tarifa] ?? 0.0) + $l['subtotal'], 2);

            if ((float) $tarifa > 0) {
                $ivas[$tarifa] = round(($ivas[$tarifa] ?? 0.0) + $l['subtotal'] * (float) $tarifa / 100, 2);
            }
        }

        krsort($subtotales, SORT_NUMERIC);
        krsort($ivas, SORT_NUMERIC);

        return ['subtotales' => $subtotales, 'ivas' => $ivas, 'total' => round(array_sum($subtotales) + array_sum($ivas), 2)];
    }

    /**
     * Datos que usa la vista del documento.
     *
     * @return array<string, mixed>
     */
    public function datos(Cotizacion $cotizacion): array
    {
        $cotizacion->loadMissing(['cliente', 'detalles', 'sucursal', 'equipo.modelo.marca']);
        $taller = Taller::query()->findOrFail($cotizacion->taller_id);
        $lineas = $this->lineas($cotizacion);
        $totales = $this->totales($lineas);

        return [
            'cotizacion' => $cotizacion,
            'taller' => $taller,
            'lineas' => $lineas,
            'totales' => $totales,
            'descuento' => round((float) $cotizacion->detalles->sum('descuento'), 2),
            'notaPrecio' => (new ParametrosTaller)->notaDePrecio($taller),
            'condiciones' => $cotizacion->condiciones ?? ($taller->configuracion['cotizacion_condiciones'] ?? null),
            'logo' => $this->logoEnLinea($taller),
        ];
    }

    /**
     * @throws RuntimeException si falta instalar dompdf
     */
    public function generar(Cotizacion $cotizacion): string
    {
        if (! $this->disponible()) {
            throw new RuntimeException('Falta instalar la librería de PDF. En la carpeta del proyecto ejecute: composer require dompdf/dompdf');
        }

        $html = view('cotizaciones.pdf', $this->datos($cotizacion))->render();

        $opciones = new Options;
        $opciones->set('defaultFont', 'DejaVu Sans');
        $opciones->set('isRemoteEnabled', false);
        $opciones->set('isHtml5ParserEnabled', true);

        $pdf = new Dompdf($opciones);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return (string) $pdf->output();
    }

    /** Nombre del archivo, por ejemplo COT-SUC-000001.pdf */
    public function nombreArchivo(Cotizacion $cotizacion): string
    {
        return preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $cotizacion->numero).'.pdf';
    }

    /** Enlace temporal para que el cliente descargue el PDF sin iniciar sesión. */
    public function enlacePublico(Cotizacion $cotizacion, int $dias = 15): string
    {
        return URL::temporarySignedRoute('cotizaciones.pdf-publico', now()->addDays($dias), ['id' => $cotizacion->id]);
    }

    /** Número en formato internacional para wa.me (Ecuador: 09XXXXXXXX pasa a 5939XXXXXXXX). */
    public function telefonoWhatsapp(?string $numero): ?string
    {
        $digitos = preg_replace('/\D+/', '', (string) $numero);

        return match (true) {
            $digitos === '' => null,
            str_starts_with($digitos, '593') => $digitos,
            str_starts_with($digitos, '0') => '593'.substr($digitos, 1),
            strlen($digitos) === 9 => '593'.$digitos,
            default => $digitos,
        };
    }

    /** Enlace de WhatsApp con el mensaje listo; la persona solo toca "enviar". */
    public function enlaceWhatsapp(Cotizacion $cotizacion): string
    {
        $cotizacion->loadMissing('cliente');
        $taller = Taller::query()->findOrFail($cotizacion->taller_id);
        $nombre = trim((string) ($cotizacion->cliente->nombres ?? ''));

        $mensaje = trim("Hola {$nombre}, le enviamos la cotización {$cotizacion->numero} de {$taller->nombre}.\n"
            .'Total: $'.number_format((float) $cotizacion->total, 2)." (incluye IVA).\n"
            .'Puede descargarla aquí: '.$this->enlacePublico($cotizacion));

        $telefono = $this->telefonoWhatsapp($cotizacion->cliente->celular ?? $cotizacion->cliente->telefono ?? null);

        return 'https://wa.me/'.($telefono ?? '').'?text='.rawurlencode($mensaje);
    }

    private function logoEnLinea(Taller $taller): ?string
    {
        if ($taller->logo_ruta === null || ! Storage::disk('marca')->exists($taller->logo_ruta)) {
            return null;
        }

        $extension = strtolower(pathinfo($taller->logo_ruta, PATHINFO_EXTENSION));
        $mime = $extension === 'png' ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('marca')->get($taller->logo_ruta));
    }
}
