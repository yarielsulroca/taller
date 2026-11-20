<?php

namespace Database\Factories;

use App\Domain\Ordenes\EstadoOT;
use App\Models\OrdenTrabajo;
use App\Models\Taller;
use App\Models\Vehiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrdenTrabajo>
 */
class OrdenTrabajoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => Taller::factory(),
            'numero' => 'OT-'.fake()->unique()->numerify('####-####'),
            'vehiculo_id' => Vehiculo::factory(),
            'cliente_id' => fn (array $atributos): int => (int) Vehiculo::query()
                ->whereKey($atributos['vehiculo_id'])
                ->value('cliente_id'),
            'estado' => EstadoOT::Iniciado,
            'motivo' => fake()->sentence(3),
            'km_ingreso' => fn (array $atributos): int => (int) Vehiculo::query()
                ->whereKey($atributos['vehiculo_id'])
                ->value('km_actual'),
            'total_centavos' => 0,
        ];
    }
}
