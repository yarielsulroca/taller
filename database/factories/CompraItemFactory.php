<?php

namespace Database\Factories;

use App\Domain\Economia\AlicuotaIva;
use App\Models\Compra;
use App\Models\CompraItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompraItem>
 */
class CompraItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'compra_id' => Compra::factory(),
            'descripcion' => fake()->words(3, true),
            'cantidad' => '1.00',
            'precio_unitario_centavos' => 100_000,
            'alicuota' => AlicuotaIva::Veintiuno,
            'neto_centavos' => 100_000,
            'iva_centavos' => 21_000,
            'subtotal_centavos' => 121_000,
        ];
    }
}
