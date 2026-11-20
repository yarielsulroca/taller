<?php

namespace Database\Factories;

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\Cuit;
use App\Domain\Fiscal\TipoPersona;
use App\Models\Empresa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Empresa>
 */
class EmpresaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'razon_social' => fake()->unique()->company().' S.A.',
            'cuit' => Cuit::deEntero(fake()->unique()->numberBetween(1, 99_999_999))->numero,
            'cond_iva' => CondicionIva::ResponsableInscripto,
            'tipo_persona' => TipoPersona::Juridica,
            'telefono' => fake()->optional()->numerify('11########'),
            'email' => fake()->optional()->companyEmail(),
            'direccion' => fake()->optional()->streetAddress(),
        ];
    }
}
