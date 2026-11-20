<?php

namespace Database\Factories;

use App\Domain\Ordenes\EstadoItem;
use App\Domain\Ordenes\TipoItem;
use App\Models\ItemOT;
use App\Models\OrdenTrabajo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemOT>
 */
class ItemOTFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'orden_id' => OrdenTrabajo::factory(),
            'tipo' => TipoItem::ManoObra,
            'descripcion' => fake()->sentence(3),
            'cantidad' => '1.00',
            'precio_unitario_centavos' => 15_000_00,
            'descuento_centavos' => 0,
            'subtotal_centavos' => 15_000_00,
            'estado' => EstadoItem::Pendiente,
        ];
    }
}
