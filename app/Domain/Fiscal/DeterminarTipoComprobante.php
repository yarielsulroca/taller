<?php

namespace App\Domain\Fiscal;

use App\Domain\Economia\TipoComprobante;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

final class DeterminarTipoComprobante
{
    public static function para(CondicionIva $emisor, CondicionIva $receptor): TipoComprobante
    {
        if ($emisor->emiteSoloC()) {
            return TipoComprobante::FacturaC;
        }

        if ($emisor->emiteSoloB()) {
            return TipoComprobante::FacturaB;
        }

        if ($emisor->esResponsableInscripto()) {
            return $receptor->esResponsableInscripto()
                ? TipoComprobante::FacturaA
                : TipoComprobante::FacturaB;
        }

        return TipoComprobante::FacturaC;
    }

    public static function asegurar(TipoComprobante $tipo, CondicionIva $emisor, CondicionIva $receptor): void
    {
        if (! $tipo->esFiscal()) {
            return;
        }

        $esperado = self::para($emisor, $receptor);

        if ($tipo !== $esperado) {
            throw ExcepcionDeDominio::de(
                CodigoError::TipoComprobanteInvalido,
                'El tipo de comprobante no corresponde. Esperado: '.$esperado->etiqueta().'. No se autocorrige.',
            );
        }
    }
}
