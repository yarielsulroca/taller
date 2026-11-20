<?php

namespace App\Actions\Fiscal;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Fiscal\ConsultarPadron;
use App\Domain\Fiscal\Cuit;
use App\Domain\Fiscal\SugerenciaPadron;
use App\Models\Taller;

final class SugerirPadron
{
    public function __construct(private ConsultarPadron $padron) {}

    public function handle(string $cuit, Taller $taller): ?SugerenciaPadron
    {
        if (! Cuit::esValido($cuit)) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'El CUIT no es válido.',
            );
        }

        if (! $taller->arcaDisponible()) {
            return null;
        }

        return $this->padron->sugerir(Cuit::de($cuit)->numero, $taller);
    }
}
