<?php

namespace Database\Factories;

use App\Domain\Economia\EstadoMovimiento;
use App\Domain\Economia\MedioPago;
use App\Domain\Economia\NaturalezaMovimiento;
use App\Domain\Economia\SignoMovimiento;
use App\Models\Movimiento;
use App\Models\Taller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Movimiento>
 */
class MovimientoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => Taller::factory(),
            'fecha' => now()->toDateString(),
            'signo' => SignoMovimiento::Ingreso,
            'naturaleza' => NaturalezaMovimiento::VentaTrabajo,
            'monto_centavos' => 10_000,
            'medio' => MedioPago::Efectivo,
            'estado' => EstadoMovimiento::Comprobado,
            'es_adelanto' => false,
        ];
    }

    public function egreso(): static
    {
        return $this->state(fn (array $attributes) => [
            'signo' => SignoMovimiento::Egreso,
            'naturaleza' => NaturalezaMovimiento::PagoProveedor,
        ]);
    }
}
