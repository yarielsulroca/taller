<?php

use App\Domain\Dinero;
use App\Domain\Economia\RentabilidadOT;

it('resta los egresos comprobados de los ingresos imputados', function () {
    $rentabilidad = new RentabilidadOT(
        Dinero::de('200.00'),
        Dinero::de('50.00'),
        Dinero::de('30.00'),
    );

    expect($rentabilidad->resultado()->formato())->toBe('150.00');
});
