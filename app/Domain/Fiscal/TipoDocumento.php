<?php

namespace App\Domain\Fiscal;

enum TipoDocumento: string
{
    case Dni = 'dni';
    case Cuit = 'cuit';
    case Cuil = 'cuil';
    case Pasaporte = 'pasaporte';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Dni => 'DNI',
            self::Cuit => 'CUIT',
            self::Cuil => 'CUIL',
            self::Pasaporte => 'Pasaporte',
        };
    }
}
