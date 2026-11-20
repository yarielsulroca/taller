<?php

use App\Domain\Dinero;
use App\Domain\Economia\PeriodicidadCuota;
use App\Domain\Economia\PlanCuotas;

it('reparte el resto en la última cuota', function () {
    $cuotas = PlanCuotas::generar(
        Dinero::de('100.00'),
        3,
        PeriodicidadCuota::Mensual,
        now(),
    );

    expect($cuotas)->toHaveCount(3)
        ->and($cuotas[0]['monto']->centavos())->toBe(3333)
        ->and($cuotas[1]['monto']->centavos())->toBe(3333)
        ->and($cuotas[2]['monto']->centavos())->toBe(3334);
});
