<?php

use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Fiscal\Cuit;

it('acepta un CUIT con dígito verificador correcto', function () {
    $cuit = Cuit::de('20-12345678-6');

    expect($cuit->numero)->toBe('20123456786')
        ->and($cuit->formato())->toBe('20-12345678-6');
});

it('rechaza un CUIT con dígito verificador incorrecto', function () {
    Cuit::de('20123456780');
})->throws(ExcepcionDeDominio::class, 'El CUIT no es válido.');
