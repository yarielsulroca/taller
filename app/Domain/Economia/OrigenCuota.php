<?php

namespace App\Domain\Economia;

enum OrigenCuota: string
{
    case Cobro = 'cobro';
    case Pago = 'pago';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Cobro => 'Cobro',
            self::Pago => 'Pago',
        };
    }
}
