<?php

use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Vehiculos\Patente;

it('normaliza la patente vieja y la mercosur', function () {
    expect(Patente::de('abc 123')->valor)->toBe('ABC123')
        ->and(Patente::de('ab-123-cd')->valor)->toBe('AB123CD');
});

it('rechaza un formato que no es argentino', function () {
    Patente::de('123ABC');
})->throws(ExcepcionDeDominio::class, 'La patente no tiene un formato argentino válido.');
