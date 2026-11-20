<?php

namespace Database\Factories;

use App\Domain\Economia\EstadoPago;
use App\Domain\Proveedores\CondicionPago;
use App\Models\Compra;
use App\Models\Proveedor;
use App\Models\Taller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Compra>
 */
class CompraFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'taller_id' => Taller::factory(),
            'proveedor_id' => Proveedor::factory(),
            'fecha' => now()->toDateString(),
            'cond_pago' => CondicionPago::Contado,
            'estado_pago' => EstadoPago::Pendiente,
            'neto_centavos' => 100_000,
            'iva_centavos' => 21_000,
            'total_centavos' => 121_000,
            'pagado_centavos' => 0,
        ];
    }
}
