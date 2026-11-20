<?php

namespace App\Domain\Fiscal;

use App\Models\Taller;

interface ConsultarPadron
{
    public function sugerir(string $cuit, Taller $taller): ?SugerenciaPadron;
}
