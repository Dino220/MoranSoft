<?php

namespace Database\Factories;

use App\Models\Taller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Taller>
 */
class TallerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => 'Taller '.fake()->company(),
            'ruc' => fake()->unique()->numerify('0##########001'),
            'razon_social' => fake()->company(),
            'direccion' => fake()->address(),
            'telefono' => fake()->numerify('04#######'),
            'email' => fake()->unique()->companyEmail(),
            'moneda' => 'USD',
            'configuracion' => ['iva_porcentaje' => 15],
            'activo' => true,
        ];
    }
}
