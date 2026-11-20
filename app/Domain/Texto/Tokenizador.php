<?php

namespace App\Domain\Texto;

final class Tokenizador
{
    /**
     * @return list<string>
     */
    public static function palabras(string $texto): array
    {
        $normalizado = Normalizador::sinAcentos($texto);
        preg_match_all('/[a-z]{3,}/', $normalizado, $coincidencias);

        return array_values(array_unique($coincidencias[0]));
    }

    public static function ultimaPalabra(string $texto): string
    {
        if (preg_match('/([^\s]+)$/u', trim($texto), $partes) !== 1) {
            return '';
        }

        return Normalizador::sinAcentos($partes[1]);
    }
}
