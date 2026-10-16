<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\TipoEquipo>
 */
class TipoEquipoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => null,
            'nombre' => fake()->unique()->word(),
            'activo' => true,
        ];
    }
}
