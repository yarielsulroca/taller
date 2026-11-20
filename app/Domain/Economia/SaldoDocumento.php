<?php

namespace App\Domain\Economia;

use App\Domain\Dinero;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

final class SaldoDocumento
{
    public static function asegurarNoExcede(Dinero $saldo, Dinero $importe): void
    {
        if ($importe->comparar($saldo) <= 0) {
            return;
        }

        throw ExcepcionDeDominio::de(
            CodigoError::CobroExcedeSaldo,
            'El importe supera el saldo pendiente.',
        );
    }
}
