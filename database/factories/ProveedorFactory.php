<?php

namespace Database\Factories;

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\Cuit;
use App\Domain\Fiscal\TipoPersona;
use App\Domain\Proveedores\CondicionPago;
use App\Models\Proveedor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Proveedor>
 */
class ProveedorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'razon_social' => fake()->unique()->company(),
            'cuit' => Cuit::deEntero(fake()->unique()->numberBetween(1, 99_999_999))->numero,
            'tipo_persona' => TipoPersona::Juridica,
            'telefono' => fake()->optional()->numerify('11########'),
            'email' => fake()->optional()->companyEmail(),
            'cond_pago' => CondicionPago::Contado,
            'cond_iva' => CondicionIva::ResponsableInscripto,
        ];
    }
}
