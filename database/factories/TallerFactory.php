<?php

namespace Database\Factories;

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\Cuit;
use App\Models\Taller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Taller>
 */
class TallerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'razon_social' => fake()->unique()->company(),
            'cuit' => Cuit::deEntero(fake()->unique()->numberBetween(1, 99_999_999))->numero,
            'cond_iva' => CondicionIva::Monotributo,
            'cond_iva_desde' => now()->toDateString(),
            'domicilio' => fake()->streetAddress(),
            'inicio_actividades' => now()->subYears(2)->toDateString(),
            'telefono' => fake()->optional()->numerify('11########'),
            'email' => fake()->optional()->companyEmail(),
        ];
    }

    public function responsableInscripto(): static
    {
        return $this->state(fn (): array => [
            'cond_iva' => CondicionIva::ResponsableInscripto,
        ]);
    }
}
