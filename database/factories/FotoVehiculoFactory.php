<?php

namespace Database\Factories;

use App\Domain\Vehiculos\VistaFoto;
use App\Models\FotoVehiculo;
use App\Models\Vehiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FotoVehiculo>
 */
class FotoVehiculoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vehiculo_id' => Vehiculo::factory(),
            'vista' => VistaFoto::Otra,
            'archivo_path' => 'vehiculos/'.fake()->uuid().'.jpg',
            'nombre_original' => 'foto.jpg',
            'content_type' => 'image/jpeg',
            'nota' => null,
        ];
    }
}
