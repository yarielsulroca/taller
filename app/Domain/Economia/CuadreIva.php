<?php

namespace App\Domain\Economia;

use App\Domain\Dinero;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

final class CuadreIva
{
    /**
     * @param  iterable<int, LineaIva>  $lineas
     */
    public static function asegurar(
        Dinero $neto,
        Dinero $iva,
        Dinero $noGravado,
        Dinero $percepciones,
        Dinero $total,
        iterable $lineas,
    ): void {
        if ($total->esCero() || $total->esNegativo()) {
            throw ExcepcionDeDominio::de(
                CodigoError::IvaNoCuadra,
                'El total tiene que ser mayor a cero.',
            );
        }

        $sumaNeto = Dinero::cero();
        $sumaIva = Dinero::cero();

        foreach ($lineas as $linea) {
            $sumaNeto = $sumaNeto->sumar($linea->neto);
            $sumaIva = $sumaIva->sumar($linea->iva);
        }

        if (! $sumaNeto->equals($neto) || ! $sumaIva->equals($iva)) {
            throw ExcepcionDeDominio::de(
                CodigoError::IvaNoCuadra,
                'El desglose de IVA no cuadra con el neto informado.',
            );
        }

        $calculado = $neto->sumar($iva)->sumar($noGravado)->sumar($percepciones);

        if (! $calculado->equals($total)) {
            throw ExcepcionDeDominio::de(
                CodigoError::IvaNoCuadra,
                'neto + IVA + no gravado + percepciones tiene que ser el total.',
            );
        }
    }
}
