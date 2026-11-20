<?php

namespace App\Domain\Economia;

use App\Domain\Dinero;

final readonly class RentabilidadOT
{
    public function __construct(
        public Dinero $ingresos,
        public Dinero $egresos,
        public Dinero $costoOperaciones,
    ) {}

    public function resultado(): Dinero
    {
        return $this->ingresos->restar($this->egresos);
    }
}
