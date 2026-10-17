<?php

namespace Database\Factories;

use App\Models\Sucursal;
use App\Models\Taller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sucursal>
 */
class SucursalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => Taller::factory(),
            'codigo' => fake()->unique()->bothify('SUC-##'),
            'nombre' => 'Sucursal '.fake()->city(),
            'direccion' => fake()->address(),
            'telefono' => fake()->numerify('04#######'),
            'email' => fake()->unique()->companyEmail(),
            'es_matriz' => false,
            'activo' => true,
        ];
    }
}
