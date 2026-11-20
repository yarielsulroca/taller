<?php

use App\Domain\Dinero;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

it('suma importes con dos decimales y sin float', function () {
    $total = Dinero::de('10.1')->sumar(Dinero::de('0.2'));

    expect($total->formato())->toBe('10.30');
});

it('resta importes y reconoce el cero', function () {
    $resultado = Dinero::de(5)->restar(Dinero::de('5.00'));

    expect($resultado->esCero())->toBeTrue();
});

it('rechaza un importe con más de dos decimales', function () {
    Dinero::de('10.123');
})->throws(ExcepcionDeDominio::class, 'El importe no es un monto válido.');

it('rechaza un texto que no es un monto', function () {
    try {
        Dinero::de('abc');
        expect(false)->toBeTrue();
    } catch (ExcepcionDeDominio $excepcion) {
        expect($excepcion->codigo())->toBe(CodigoError::SolicitudInvalida)
            ->and($excepcion->status())->toBe(400);
    }
});
