<?php

namespace App\Support;

final class ValorOpcional
{
    public static function entero(mixed $valor): ?int
    {
        if (! is_numeric($valor)) {
            return null;
        }

        return (int) $valor;
    }

    public static function texto(mixed $valor): ?string
    {
        if (! is_string($valor) || $valor === '') {
            return null;
        }

        return $valor;
    }
}
