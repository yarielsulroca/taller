<?php

namespace Database\Factories;

use App\Models\PeriodoCerrado;
use App\Models\Taller;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PeriodoCerrado>
 */
class PeriodoCerradoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => Taller::factory(),
            'desde' => now()->startOfMonth()->toDateString(),
            'hasta' => now()->endOfMonth()->toDateString(),
            'cerrado_por' => User::factory(),
            'cerrado_en' => now(),
            'motivo' => 'Cierre de mes',
        ];
    }

    public function reabierto(): static
    {
        return $this->state(fn (): array => [
            'reabierto_por' => User::factory(),
            'reabierto_en' => now(),
        ]);
    }
}
