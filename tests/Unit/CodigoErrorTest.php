<?php

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

it('mapea taller_distinto a 409', function () {
    $excepcion = ExcepcionDeDominio::de(
        CodigoError::TallerDistinto,
        'La orden no pertenece a este taller.',
    );

    expect($excepcion->codigo())->toBe(CodigoError::TallerDistinto)
        ->and($excepcion->status())->toBe(409)
        ->and($excepcion->getMessage())->toBe('La orden no pertenece a este taller.');
});

it('mapea el cuadre de IVA a 422', function () {
    expect(CodigoError::IvaNoCuadra->status())->toBe(422);
});
