<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\Vehiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehiculo>
 */
class VehiculoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patente' => strtoupper(fake()->unique()->bothify('???###')),
            'marca' => fake()->randomElement(['Ford', 'VW', 'Chevrolet', 'Fiat', 'Toyota']),
            'modelo' => fake()->word(),
            'anio' => fake()->numberBetween(2005, 2026),
            'vin' => fake()->optional()->bothify('#################'),
            'motor' => fake()->optional()->bothify('??####'),
            'color' => fake()->optional()->safeColorName(),
            'km_actual' => fake()->numberBetween(0, 200_000),
            'cliente_id' => Cliente::factory(),
        ];
    }
}
