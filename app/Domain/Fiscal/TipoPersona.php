<?php

namespace App\Domain\Fiscal;

enum TipoPersona: string
{
    case Fisica = 'fisica';
    case Juridica = 'juridica';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Fisica => 'Persona física',
            self::Juridica => 'Persona jurídica',
        };
    }
}
