<?php

namespace Database\Factories;

use App\Domain\Catalogos\TipoRubro;
use App\Models\Rubro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rubro>
 */
class RubroFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->words(2, true),
            'tipo' => TipoRubro::Bien,
        ];
    }
}
