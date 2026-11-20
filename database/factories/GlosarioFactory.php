<?php

namespace Database\Factories;

use App\Domain\Texto\Normalizador;
use App\Models\Glosario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Glosario>
 */
class GlosarioFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $termino = fake()->unique()->word();

        return [
            'termino' => $termino,
            'clave' => Normalizador::sinAcentos($termino),
            'categoria' => 'taller',
            'usos' => 1,
            'activo' => true,
        ];
    }
}
