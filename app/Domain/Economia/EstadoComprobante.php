<?php

namespace App\Domain\Economia;

enum EstadoComprobante: string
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
