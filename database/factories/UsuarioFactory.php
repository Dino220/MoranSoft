<?php

namespace Database\Factories;

use App\Models\Rol;
use App\Models\Taller;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => Taller::factory(),
            'rol_id' => Rol::factory(),
            'cedula' => fake()->unique()->numerify('##########'),
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'telefono' => fake()->numerify('09########'),
            'password' => static::$password ??= Hash::make('password'),
            'especialidad' => fake()->randomElement(['Fuentes', 'Mainboard', 'Paneles', 'T-CON']),
            'costo_hora' => fake()->randomFloat(2, 4, 12),
            'activo' => true,
            'remember_token' => Str::random(10),
        ];
    }
}
