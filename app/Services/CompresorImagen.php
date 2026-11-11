<?php

namespace App\Services;

use GdImage;

/**
 * Reduce las fotos para que no ocupen espacio de más: las achica a un lado máximo y las vuelve a guardar
 * con menos calidad. Una foto de celular de 5 MB queda en unos 150-300 KB sin perder lo que se necesita ver.
 * Necesita la extensión GD de PHP (viene activa en Laragon); sin ella devuelve null y se guarda el original.
 */
class CompresorImagen
{
    public function disponible(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromstring') && function_exists('imagejpeg');
    }

    /**
     * @return array{contenido: string, mime: string, extension: string}|null
     */
    public function comprimir(string $ruta, int $ladoMaximo = 1600, int $calidad = 72, bool $conservarTransparencia = false): ?array
    {
        if (! $this->disponible()) {
            return null;
        }

        $bytes = @file_get_contents($ruta);

        if ($bytes === false || $bytes === '') {
            return null;
        }

        $origen = @imagecreatefromstring($bytes);

        if (! $origen instanceof GdImage) {
            return null;
        }

        $origen = $this->orientar($origen, $ruta);
        $ancho = imagesx($origen);
        $alto = imagesy($origen);
        $escala = min(1, $ladoMaximo / max($ancho, $alto, 1));
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));

        $destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);

        if ($conservarTransparencia) {
            imagealphablending($destino, false);
            imagesavealpha($destino, true);
            imagefill($destino, 0, 0, (int) imagecolorallocatealpha($destino, 0, 0, 0, 127));
        } else {
            imagefill($destino, 0, 0, (int) imagecolorallocate($destino, 255, 255, 255));
        }

        imagecopyresampled($destino, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        ob_start();
        $conservarTransparencia ? imagepng($destino, null, 7) : imagejpeg($destino, null, $calidad);
        $contenido = (string) ob_get_clean();

        if ($contenido === '') {
            return null;
        }

        return [
            'contenido' => $contenido,
            'mime' => $conservarTransparencia ? 'image/png' : 'image/jpeg',
            'extension' => $conservarTransparencia ? 'png' : 'jpg',
        ];
    }

    /** Los celulares guardan la foto "de lado" y lo anotan en EXIF; aquí se endereza. */
    private function orientar(GdImage $imagen, string $ruta): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $imagen;
        }

        $exif = @exif_read_data($ruta);
        $orientacion = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        $grados = match ($orientacion) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($grados === 0) {
            return $imagen;
        }

        $girada = imagerotate($imagen, $grados, 0);

        return $girada instanceof GdImage ? $girada : $imagen;
    }
}
