<?php

namespace App\Domain\Vencimientos;

enum PeriodicidadGasto: string
{
    case Semanal = 'semanal';
    case Quincenal = 'quincenal';
    case Mensual = 'mensual';
    case Bimestral = 'bimestral';
    case Trimestral = 'trimestral';
    case Anual = 'anual';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Semanal => 'Semanal',
            self::Quincenal => 'Quincenal (15 y fin de mes)',
            self::Mensual => 'Mensual',
            self::Bimestral => 'Bimestral',
            self::Trimestral => 'Trimestral',
            self::Anual => 'Anual',
        };
    }

    /**
     * Cantidad de meses entre vencimientos; null para las periodicidades que no van por mes.
     */
    public function meses(): ?int
    {
        return match ($this) {
            self::Mensual => 1,
            self::Bimestral => 2,
            self::Trimestral => 3,
            self::Anual => 12,
            self::Semanal, self::Quincenal => null,
        };
    }
}
