<?php

namespace App\Domain\Ordenes;

enum MomentoEvidencia: string
{
    case Antes = 'antes';
    case Durante = 'durante';
    case Despues = 'despues';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Antes => 'Antes',
            self::Durante => 'Durante',
            self::Despues => 'Después',
        };
    }
}
