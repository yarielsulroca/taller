<?php

use App\Domain\Dinero;
use App\Domain\Economia\AlicuotaIva;
use App\Domain\Economia\CuadreIva;
use App\Domain\Economia\LineaIva;
use App\Domain\Errores\ExcepcionDeDominio;

it('acepta un desglose de IVA que cuadra', function () {
    $neto = Dinero::de('100.00');
    $iva = AlicuotaIva::Veintiuno->ivaDe($neto);

    CuadreIva::asegurar(
        $neto,
        $iva,
        Dinero::cero(),
        Dinero::cero(),
        $neto->sumar($iva),
        [new LineaIva(AlicuotaIva::Veintiuno, $neto, $iva)],
    );

    expect($iva->formato())->toBe('21.00');
});

it('rechaza un total que no sale del neto más el IVA', function () {
    $neto = Dinero::de('100.00');
    $iva = AlicuotaIva::Veintiuno->ivaDe($neto);

    expect(fn () => CuadreIva::asegurar(
        $neto,
        $iva,
        Dinero::cero(),
        Dinero::cero(),
        Dinero::de('120.00'),
        [new LineaIva(AlicuotaIva::Veintiuno, $neto, $iva)],
    ))->toThrow(ExcepcionDeDominio::class);
});
