<?php

namespace App\Domain\Economia;

enum TipoRetencion: string
{
    case Iibb = 'iibb';
    case Iva = 'iva';
    case Ganancias = 'ganancias';
    case Suss = 'suss';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Iibb => 'Ingresos Brutos',
            self::Iva => 'IVA',
            self::Ganancias => 'Ganancias',
            self::Suss => 'SUSS',
        };
    }
}
