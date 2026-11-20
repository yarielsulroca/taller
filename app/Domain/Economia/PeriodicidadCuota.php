<?php

namespace App\Domain\Economia;

enum PeriodicidadCuota: string
{
    case Diaria = 'diaria';
    case Semanal = 'semanal';
    case Quincenal = 'quincenal';
    case Mensual = 'mensual';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Diaria => 'Diaria',
            self::Semanal => 'Semanal',
            self::Quincenal => 'Quincenal',
            self::Mensual => 'Mensual',
        };
    }
}
