<?php

namespace App\Domain\Ordenes;

use App\Domain\Dinero;

final class TotalesOT
{
    /**
     * @param  iterable<int, LineaPresupuesto>  $lineas
     */
    public static function de(iterable $lineas): Dinero
    {
        $total = Dinero::cero();

        foreach ($lineas as $linea) {
            $total = $total->sumar($linea->subtotal());
        }

        return $total;
    }

    /**
     * @param  iterable<int, LineaPresupuesto>  $lineas
     */
    public static function hayItemConPrecio(iterable $lineas): bool
    {
        foreach ($lineas as $linea) {
            if ($linea->computaEnTotal()) {
                return true;
            }
        }

        return false;
    }
}
