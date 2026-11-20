<?php

namespace App\Support\Padron;

use App\Domain\Fiscal\ConsultarPadron;
use App\Domain\Fiscal\SugerenciaPadron;
use App\Models\Taller;

final class PadronArca implements ConsultarPadron
{
    public function sugerir(string $cuit, Taller $taller): ?SugerenciaPadron
    {
        if (! $taller->arcaDisponible()) {
            return null;
        }

        return null;
    }
}
