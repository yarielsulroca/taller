<?php

namespace App\Domain\Economia;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Models\OrdenTrabajo;

final class PertenenciaTaller
{
    public static function asegurar(?OrdenTrabajo $orden, int $tallerId): void
    {
        if ($orden === null) {
            return;
        }

        if ($orden->taller_id === $tallerId) {
            return;
        }

        throw ExcepcionDeDominio::de(
            CodigoError::TallerDistinto,
            'Esa orden es de otro taller.',
        );
    }
}
