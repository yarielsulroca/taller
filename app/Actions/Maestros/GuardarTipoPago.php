<?php

namespace App\Actions\Maestros;

use App\Models\TipoPago;

final class GuardarTipoPago
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos, ?TipoPago $tipoPago = null): TipoPago
    {
        $tipoPago ??= new TipoPago;
        $tipoPago->fill([
            'nombre' => trim((string) $datos['nombre']),
        ]);
        $tipoPago->save();

        return $tipoPago;
    }
}
