<?php

namespace App\Actions\Fiscal;

use App\Models\PuntoVenta;

final class DesactivarPuntoVenta
{
    public function handle(PuntoVenta $punto): PuntoVenta
    {
        $punto->forceFill(['activo' => false])->save();

        return $punto;
    }
}
