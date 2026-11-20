<?php

namespace Tests\Support;

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\ConsultarPadron;
use App\Domain\Fiscal\SugerenciaPadron;
use App\Models\Taller;

final class PadronFalso implements ConsultarPadron
{
    public int $consultas = 0;

    public function __construct(
        public ?SugerenciaPadron $sugerencia = new SugerenciaPadron(
            'ACME SA',
            CondicionIva::ResponsableInscripto,
            'San Martín 100',
        ),
    ) {}

    public function sugerir(string $cuit, Taller $taller): ?SugerenciaPadron
    {
        $this->consultas++;

        return $this->sugerencia;
    }
}
