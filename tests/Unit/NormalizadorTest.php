<?php

use App\Domain\Texto\Normalizador;

it('encuentra Pérez al buscar perez', function () {
    expect(Normalizador::sinAcentos('Pérez'))->toBe('perez');
});

it('quita acentos y pasa a minúsculas', function (string $entrada, string $esperado) {
    expect(Normalizador::sinAcentos($entrada))->toBe($esperado);
})->with([
    ['Müller', 'muller'],
    ['  Ñandú  ', 'nandu'],
    ['José María', 'jose maria'],
]);
