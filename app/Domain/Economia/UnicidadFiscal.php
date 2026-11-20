<?php

namespace App\Domain\Economia;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

final class UnicidadFiscal
{
    public static function asegurar(bool $yaExiste): void
    {
        if (! $yaExiste) {
            return;
        }

        throw ExcepcionDeDominio::de(
            CodigoError::FacturaDuplicada,
            'Esa factura ya está cargada.',
        );
    }
}
