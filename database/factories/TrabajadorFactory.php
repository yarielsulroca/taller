<?php

namespace Database\Factories;

use App\Domain\Personal\PeriodicidadPago;
use App\Domain\Personal\TipoRemuneracion;
use App\Models\Trabajador;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trabajador>
 */
class TrabajadorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'tipo_remuneracion' => TipoRemuneracion::Sueldo,
            'monto_periodo_centavos' => 800_000_00,
            'valor_hora_centavos' => null,
            'porcentaje_comision' => null,
            'periodicidad_pago' => PeriodicidadPago::Mensual,
        ];
    }

    public function jornal(): static
    {
        return $this->state(fn (array $attributes) => [
            'tipo_remuneracion' => TipoRemuneracion::Jornal,
            'monto_periodo_centavos' => null,
            'valor_hora_centavos' => 5_000_00,
            'porcentaje_comision' => null,
            'periodicidad_pago' => PeriodicidadPago::PorJornal,
        ]);
    }

    public function comision(): static
    {
        return $this->state(fn (array $attributes) => [
            'tipo_remuneracion' => TipoRemuneracion::Comision,
            'monto_periodo_centavos' => null,
            'valor_hora_centavos' => null,
            'porcentaje_comision' => '15.00',
            'periodicidad_pago' => PeriodicidadPago::Mensual,
        ]);
    }
}
