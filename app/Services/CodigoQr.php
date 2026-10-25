<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Genera códigos QR en SVG (no necesita extensiones de imagen). Margen de 4 módulos y corrección de errores M,
 * para que se lea bien impreso.
 */
class CodigoQr
{
    public static function svg(string $contenido, int $tamano = 200): string
    {
        $nivel = ErrorCorrectionLevel::M();

        $escritor = new Writer(new ImageRenderer(new RendererStyle($tamano, 4), new SvgImageBackEnd));

        return trim((string) preg_replace('/^<\?xml[^>]*\?>\s*/', '', $escritor->writeString($contenido, 'UTF-8', $nivel)));
    }
}
