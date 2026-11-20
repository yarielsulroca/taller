<?php

namespace App\Domain\Ordenes;

enum OrigenPieza: string
{
    case Taller = 'taller';
    case Cliente = 'cliente';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Taller => 'Del taller',
            self::Cliente => 'Del cliente',
        };
    }
}
