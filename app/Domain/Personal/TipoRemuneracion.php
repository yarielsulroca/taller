<?php

namespace App\Domain\Personal;

enum TipoRemuneracion: string
{
    case Sueldo = 'sueldo';
    case Jornal = 'jornal';
    case Comision = 'comision';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Sueldo => 'Sueldo',
            self::Jornal => 'Jornal',
            self::Comision => 'Comisión',
        };
    }
}
