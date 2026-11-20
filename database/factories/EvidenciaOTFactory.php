<?php

namespace Database\Factories;

use App\Domain\Ordenes\MomentoEvidencia;
use App\Models\EvidenciaOT;
use App\Models\OrdenTrabajo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EvidenciaOT>
 */
class EvidenciaOTFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'orden_id' => OrdenTrabajo::factory(),
            'momento' => MomentoEvidencia::Antes,
            'archivo_path' => 'ordenes/'.fake()->uuid().'.jpg',
            'nombre_original' => 'foto.jpg',
            'content_type' => 'image/jpeg',
        ];
    }
}
