<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\ModeloEquipo;
use App\Models\Taller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Equipo>
 */
class EquipoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => Taller::factory(),
            'cliente_id' => Cliente::factory(),
            'modelo_equipo_id' => ModeloEquipo::factory(),
            'serie' => fake()->unique()->bothify('SN-########'),
            'color' => fake()->randomElement(['Negro', 'Plata', 'Blanco']),
            'pulgadas' => fake()->randomElement([32, 43, 50, 55]),
            'observaciones' => null,
        ];
    }
}
