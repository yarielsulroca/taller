<?php

namespace App\Domain\Fiscal;

enum AmbienteArca: string
{
    case Homologacion = 'homologacion';
    case Produccion = 'produccion';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Homologacion => 'Homologación',
            self::Produccion => 'Producción',
        };
    }
}
