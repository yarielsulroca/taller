<?php

namespace App\Domain\Fiscal;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

final class PuntoVentaHabilitado
{
    /**
     * @param  list<int>  $activos
     */
    public static function asegurar(int $punto, array $activos): void
    {
        if ($activos === []) {
            return;
        }

        if (! in_array($punto, $activos, true)) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'Ese punto de venta no está habilitado en este taller.',
            );
        }
    }
}
