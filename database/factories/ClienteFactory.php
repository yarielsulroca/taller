<?php

namespace Database\Factories;

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\TipoDocumento;
use App\Domain\Fiscal\TipoPersona;
use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'tipo_doc' => TipoDocumento::Dni,
            'nro_doc' => (string) fake()->unique()->numberBetween(10_000_000, 49_999_999),
            'telefono' => fake()->optional()->numerify('11########'),
            'email' => fake()->optional()->safeEmail(),
            'cond_iva' => CondicionIva::ConsumidorFinal,
            'tipo_persona' => TipoPersona::Fisica,
            'empresa_id' => null,
        ];
    }
}
