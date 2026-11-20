<?php

use App\Domain\Texto\Distancia;
use App\Domain\Texto\Tokenizador;

it('mide la distancia y el umbral según el largo', function () {
    expect(Distancia::levenshtein('correa', 'corea'))->toBe(1)
        ->and(Distancia::umbral(4))->toBe(1)
        ->and(Distancia::umbral(6))->toBe(2)
        ->and(Distancia::umbral(12))->toBe(3);
});

it('tokeniza palabras de al menos tres letras sin acentos', function () {
    expect(Tokenizador::palabras('Cambio de corréa y filtro'))
        ->toBe(['cambio', 'correa', 'filtro']);
});
