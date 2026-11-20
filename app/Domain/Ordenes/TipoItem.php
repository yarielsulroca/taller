<?php

namespace App\Domain\Ordenes;

enum TipoItem: string
{
    case ManoObra = 'mano_obra';
    case Repuesto = 'repuesto';
    case Servicio = 'servicio';

    public function etiqueta(): string
    {
        return match ($this) {
            self::ManoObra => 'Mano de obra',
            self::Repuesto => 'Repuesto',
            self::Servicio => 'Servicio',
        };
    }
}
