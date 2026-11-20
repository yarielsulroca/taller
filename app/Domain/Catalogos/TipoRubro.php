<?php

namespace App\Domain\Catalogos;

enum TipoRubro: string
{
    case Bien = 'bien';
    case Costo = 'costo';
    case Impuesto = 'impuesto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Bien => 'Bien',
            self::Costo => 'Costo',
            self::Impuesto => 'Impuesto',
        };
    }
}
