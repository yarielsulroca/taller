<?php

namespace Database\Factories;

use App\Domain\Vencimientos\EstadoVencimiento;
use App\Domain\Vencimientos\OrigenVencimiento;
use App\Models\GastoFijo;
use App\Models\Taller;
use App\Models\Trabajador;
use App\Models\Vencimiento;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vencimiento>
 */
class VencimientoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => Taller::factory(),
            'origen' => OrigenVencimiento::GastoFijo,
            'gasto_fijo_id' => GastoFijo::factory(),
            'trabajador_id' => null,
            'concepto' => 'Alquiler del galpón',
            'monto_centavos' => 350_000_00,
            'fecha_vencimiento' => now()->addDays(3)->toDateString(),
            'estado' => EstadoVencimiento::Pendiente,
            'clave' => 'test:'.Str::uuid()->toString(),
        ];
    }

    public function sueldo(): static
    {
        return $this->state(fn (): array => [
            'origen' => OrigenVencimiento::Sueldo,
            'gasto_fijo_id' => null,
            'trabajador_id' => Trabajador::factory(),
            'concepto' => 'Sueldo',
            'monto_centavos' => 900_000_00,
            'periodo_desde' => now()->startOfMonth()->toDateString(),
            'periodo_hasta' => now()->endOfMonth()->toDateString(),
        ]);
    }

    public function vencido(): static
    {
        return $this->state(fn (): array => [
            'fecha_vencimiento' => now()->subDay()->toDateString(),
        ]);
    }
}
