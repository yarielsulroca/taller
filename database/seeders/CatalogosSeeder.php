<?php

namespace Database\Seeders;

use App\Domain\Catalogos\TipoRubro;
use App\Models\Rubro;
use App\Models\TipoPago;
use Illuminate\Database\Seeder;

class CatalogosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rubros = [
            ['nombre' => 'Repuestos', 'tipo' => TipoRubro::Bien],
            ['nombre' => 'Insumos', 'tipo' => TipoRubro::Bien],
            ['nombre' => 'Herramientas', 'tipo' => TipoRubro::Bien],
            ['nombre' => 'Alquiler', 'tipo' => TipoRubro::Costo],
            ['nombre' => 'Servicios', 'tipo' => TipoRubro::Costo],
            ['nombre' => 'IVA', 'tipo' => TipoRubro::Impuesto],
            ['nombre' => 'IIBB', 'tipo' => TipoRubro::Impuesto],
        ];

        foreach ($rubros as $rubro) {
            Rubro::query()->firstOrCreate(
                ['nombre' => $rubro['nombre']],
                ['tipo' => $rubro['tipo']],
            );
        }

        $tipos = [
            'Sueldos',
            'Jornales',
            'Comisiones',
            'Flete',
            'Tercerizado',
            'Alquiler',
            'Servicios públicos',
        ];

        foreach ($tipos as $nombre) {
            TipoPago::query()->firstOrCreate(['nombre' => $nombre]);
        }
    }
}
