<?php

namespace Database\Factories;

use App\Models\OrdenEvidencia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrdenEvidencia>
 */
class OrdenEvidenciaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tipo' => 'recepcion',
            'ruta' => 'pruebas/evidencia.jpg',
            'nombre_original' => 'evidencia.jpg',
            'mime' => 'image/jpeg',
            'tamano' => 1024,
            'hash_sha256' => str_repeat('a', 64),
        ];
    }
}
