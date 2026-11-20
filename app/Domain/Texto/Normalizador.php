<?php

namespace App\Domain\Texto;

use Normalizer;

final class Normalizador
{
    public static function sinAcentos(string $texto): string
    {
        $texto = mb_strtolower(trim($texto), 'UTF-8');

        if (class_exists(Normalizer::class)) {
            $descompuesto = Normalizer::normalize($texto, Normalizer::FORM_D);

            if (is_string($descompuesto)) {
                $sinMarcas = preg_replace('/\p{Mn}+/u', '', $descompuesto);
                $texto = is_string($sinMarcas) ? $sinMarcas : $texto;
            }
        }

        return strtr($texto, [
            'á' => 'a',
            'à' => 'a',
            'ä' => 'a',
            'é' => 'e',
            'è' => 'e',
            'ë' => 'e',
            'í' => 'i',
            'ì' => 'i',
            'ï' => 'i',
            'ó' => 'o',
            'ò' => 'o',
            'ö' => 'o',
            'ú' => 'u',
            'ù' => 'u',
            'ü' => 'u',
            'ñ' => 'n',
        ]);
    }
}
