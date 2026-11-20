<?php

namespace App\Domain\Vencimientos;

enum EstadoVencimiento: string
{
    case Pendiente = 'pendiente';
    case Pagado = 'pagado';
    case Omitido = 'omitido';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Pagado => 'Pagado',
            self::Omitido => 'Omitido',
        };
    }

    public function estaResuelto(): bool
    {
        return $this !== self::Pendiente;
    }
}
