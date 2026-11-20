<?php

namespace App\Domain\Economia;

use App\Domain\Dinero;

enum AlicuotaIva: string
{
    case Cero = '0';
    case DiezCinco = '10.5';
    case Veintiuno = '21';
    case Veintisiete = '27';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Cero => '0 %',
            self::DiezCinco => '10,5 %',
            self::Veintiuno => '21 %',
            self::Veintisiete => '27 %',
        };
    }

    public function ivaDe(Dinero $neto): Dinero
    {
        $centavos = match ($this) {
            self::Cero => 0,
            self::DiezCinco => intdiv($neto->centavos() * 105, 1000),
            self::Veintiuno => intdiv($neto->centavos() * 21, 100),
            self::Veintisiete => intdiv($neto->centavos() * 27, 100),
        };

        return Dinero::deCentavos($centavos);
    }
}
