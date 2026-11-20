<?php

namespace App\Domain\Busqueda;

use App\Domain\Texto\Normalizador;

final class Buscador
{
    public static function termino(string $q): ?string
    {
        $normalizado = Normalizador::sinAcentos($q);

        if ($normalizado === '') {
            return null;
        }

        return addcslashes($normalizado, '%_\\');
    }
}
