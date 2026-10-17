<?php

namespace Database\Factories;

use App\Models\Marca;
use App\Models\ModeloEquipo;
use App\Models\TipoEquipo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModeloEquipo>
 */
class ModeloEquipoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => null,
            'marca_id' => Marca::factory(),
            'tipo_equipo_id' => TipoEquipo::factory(),
            'nombre' => fake()->unique()->bothify('Modelo ??-###'),
            'activo' => true,
        ];
    }
}
