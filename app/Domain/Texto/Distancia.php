<?php

namespace App\Domain\Texto;

final class Distancia
{
    public static function levenshtein(string $a, string $b): int
    {
        return levenshtein($a, $b);
    }

    public static function umbral(int $largo): int
    {
        if ($largo <= 4) {
            return 1;
        }

        if ($largo <= 8) {
            return 2;
        }

        return 3;
    }
}
