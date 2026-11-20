<?php

namespace Database\Factories;

use App\Models\OrdenTrabajo;
use App\Models\ParticipacionOT;
use App\Models\Trabajador;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParticipacionOT>
 */
class ParticipacionOTFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'orden_id' => OrdenTrabajo::factory(),
            'trabajador_id' => Trabajador::factory(),
            'desde' => now()->subHours(2),
            'hasta' => now(),
            'horas' => '2.00',
            'notas' => fake()->optional()->sentence(),
        ];
    }
}
