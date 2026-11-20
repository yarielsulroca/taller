<?php

namespace App\Domain\Economia;

enum EstadoMovimiento: string
{
    case Pendiente = 'pendiente';
    case Comprobado = 'comprobado';
    case Anulado = 'anulado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Comprobado => 'Comprobado',
            self::Anulado => 'Anulado',
        };
    }
}
