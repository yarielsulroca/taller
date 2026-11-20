<?php

namespace Database\Factories;

use App\Domain\Economia\EstadoComprobante;
use App\Domain\Economia\OrigenComprobante;
use App\Domain\Economia\TipoComprobante;
use App\Domain\Fiscal\Cuit;
use App\Models\Comprobante;
use App\Models\Taller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comprobante>
 */
class ComprobanteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => Taller::factory(),
            'origen' => OrigenComprobante::Taller,
            'tipo' => TipoComprobante::FacturaA,
            'es_fiscal' => true,
            'cuit_emisor' => Cuit::deEntero(fake()->unique()->numberBetween(1, 99_999_999))->numero,
            'emisor_razon' => fake()->company(),
            'pto_venta' => fake()->unique()->numberBetween(1, 99_999),
            'numero' => fake()->unique()->numberBetween(1, 999_999),
            'fecha' => now()->toDateString(),
            'neto_centavos' => 100_000,
            'iva_centavos' => 21_000,
            'total_centavos' => 121_000,
            'estado' => EstadoComprobante::Comprobado,
        ];
    }
}
