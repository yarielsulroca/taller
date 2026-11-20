<?php

namespace App\Domain\Vencimientos;

enum OrigenVencimiento: string
{
    case GastoFijo = 'gasto_fijo';
    case Sueldo = 'sueldo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::GastoFijo => 'Gasto fijo',
            self::Sueldo => 'Sueldo',
        };
    }
}
