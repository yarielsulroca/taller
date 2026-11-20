<?php

namespace App\Domain\Economia;

enum SignoMovimiento: string
{
    case Ingreso = 'ingreso';
    case Egreso = 'egreso';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Ingreso => 'Ingreso',
            self::Egreso => 'Egreso',
        };
    }
}
