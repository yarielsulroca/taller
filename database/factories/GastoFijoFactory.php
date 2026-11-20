<?php

namespace Database\Factories;

use App\Domain\Vencimientos\PeriodicidadGasto;
use App\Models\GastoFijo;
use App\Models\Taller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GastoFijo>
 */
class GastoFijoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => Taller::factory(),
            'concepto' => 'Alquiler del galpón',
            'monto_estimado_centavos' => 350_000_00,
            'periodicidad' => PeriodicidadGasto::Mensual,
            'dia_vencimiento' => 10,
            'inicio' => now()->subMonths(2)->startOfMonth()->toDateString(),
            'fin' => null,
            'dias_aviso' => 5,
        ];
    }
}
