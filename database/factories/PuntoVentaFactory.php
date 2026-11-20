<?php

namespace Database\Factories;

use App\Models\PuntoVenta;
use App\Models\Taller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PuntoVenta>
 */
class PuntoVentaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => Taller::factory(),
            'numero' => fake()->unique()->numberBetween(1, 99999),
            'alias' => 'Casa central',
            'activo' => true,
        ];
    }
}
