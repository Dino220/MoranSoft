<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\ModeloEquipo;
use App\Models\OrdenServicio;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Las pruebas deben indicar taller_id; los demás datos se crean dentro de ese taller.
 *
 * @extends Factory<OrdenServicio>
 */
class OrdenServicioFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => fn () => Taller::factory()->create()->id,
            'sucursal_id' => fn (array $atributos) => Sucursal::factory()->create(['taller_id' => $atributos['taller_id']])->id,
            'cliente_id' => fn (array $atributos) => Cliente::factory()->create(['taller_id' => $atributos['taller_id']])->id,
            'equipo_id' => fn (array $atributos) => Equipo::factory()->create([
                'taller_id' => $atributos['taller_id'],
                'cliente_id' => $atributos['cliente_id'],
                'modelo_equipo_id' => ModeloEquipo::factory(),
            ])->id,
            'tipo_servicio' => 'reparacion',
            'prioridad' => 'normal',
            'falla_reportada' => 'No enciende',
            'garantia_tipo' => 'sin_garantia',
            'garantia_valor' => null,
            'recibido_por_usuario_id' => fn (array $atributos) => Usuario::factory()->create(['taller_id' => $atributos['taller_id']])->id,
        ];
    }
}
