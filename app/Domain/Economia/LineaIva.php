<?php

namespace App\Domain\Economia;

use App\Domain\Dinero;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

final readonly class LineaIva
{
    public function __construct(
        public AlicuotaIva $alicuota,
        public Dinero $neto,
        public Dinero $iva,
    ) {
        $esperado = $alicuota->ivaDe($neto);

        if (! $esperado->equals($iva)) {
            throw ExcepcionDeDominio::de(
                CodigoError::IvaNoCuadra,
                'El IVA de la alícuota '.$alicuota->etiqueta().' no cuadra.',
            );
        }
    }
}
