<?php

namespace Database\Factories;

use App\Domain\Economia\EstadoCuota;
use App\Domain\Economia\OrigenCuota;
use App\Models\Compra;
use App\Models\Cuota;
use App\Models\Taller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cuota>
 */
class CuotaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => Taller::factory(),
            'origen' => OrigenCuota::Pago,
            'referencia_tipo' => 'compra',
            'referencia_id' => Compra::factory(),
            'numero' => 1,
            'fecha_vencimiento' => now()->addMonth()->toDateString(),
            'monto_centavos' => 121_000,
            'monto_pagado_centavos' => 0,
            'estado' => EstadoCuota::Pendiente,
        ];
    }
}
