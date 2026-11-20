<?php

namespace Database\Seeders;

use App\Domain\Texto\Normalizador;
use App\Models\Glosario;
use Illuminate\Database\Seeder;

class GlosarioSeeder extends Seeder
{
    public function run(): void
    {
        $terminos = [
            'correa',
            'distribucion',
            'embrague',
            'frenos',
            'aceite',
            'filtro',
            'bateria',
            'alternador',
            'arranque',
            'amortiguador',
            'radiador',
            'termostato',
            'inyectores',
            'bujias',
            'pastillas',
            'disco',
            'ruleman',
            'semieje',
            'homocinetica',
            'escape',
            'catalizador',
            'diagnostico',
            'ruido',
            'vibracion',
            'perdida',
            'humo',
            'motor',
        ];

        foreach ($terminos as $termino) {
            Glosario::query()->firstOrCreate(
                ['clave' => Normalizador::sinAcentos($termino)],
                [
                    'termino' => $termino,
                    'categoria' => 'taller',
                    'usos' => 3,
                ],
            );
        }
    }
}
