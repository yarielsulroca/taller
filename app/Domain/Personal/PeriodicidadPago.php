<?php

namespace App\Domain\Personal;

enum PeriodicidadPago: string
{
    case Semanal = 'semanal';
    case Quincenal = 'quincenal';
    case Mensual = 'mensual';
    case PorJornal = 'por_jornal';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Semanal => 'Semanal',
            self::Quincenal => 'Quincenal',
            self::Mensual => 'Mensual',
            self::PorJornal => 'Por jornal',
        };
    }
}
