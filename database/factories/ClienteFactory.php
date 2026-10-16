<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\Taller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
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
            'tipo_identificacion' => 'cedula',
            'identificacion' => fake()->unique()->numerify('09#######'),
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'telefono' => null,
            'celular' => fake()->numerify('09########'),
            'email' => fake()->unique()->safeEmail(),
            'direccion' => fake()->address(),
            'ciudad' => 'Guayaquil',
            'notas' => null,
            'activo' => true,
        ];
    }
}
