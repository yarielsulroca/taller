<?php

use App\Domain\Economia\TipoComprobante;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\DeterminarTipoComprobante;
use App\Domain\Fiscal\PuntoVentaHabilitado;

it('emite factura C si el emisor es monotributo', function () {
    expect(DeterminarTipoComprobante::para(
        CondicionIva::Monotributo,
        CondicionIva::ResponsableInscripto,
    ))->toBe(TipoComprobante::FacturaC);
});

it('emite factura A si ambos son responsables inscriptos', function () {
    expect(DeterminarTipoComprobante::para(
        CondicionIva::ResponsableInscripto,
        CondicionIva::ResponsableInscripto,
    ))->toBe(TipoComprobante::FacturaA);
});

it('emite factura B si el emisor es RI y el receptor no', function () {
    expect(DeterminarTipoComprobante::para(
        CondicionIva::ResponsableInscripto,
        CondicionIva::ConsumidorFinal,
    ))->toBe(TipoComprobante::FacturaB);
});

it('emite factura B si el emisor es exento', function () {
    expect(DeterminarTipoComprobante::para(
        CondicionIva::Exento,
        CondicionIva::ResponsableInscripto,
    ))->toBe(TipoComprobante::FacturaB);
});

it('no autocorrige un tipo incorrecto', function () {
    DeterminarTipoComprobante::asegurar(
        TipoComprobante::FacturaA,
        CondicionIva::Monotributo,
        CondicionIva::ConsumidorFinal,
    );
})->throws(ExcepcionDeDominio::class, 'El tipo de comprobante no corresponde. Esperado: Factura C. No se autocorrige.');

it('deja pasar cualquier punto si no hay lista habilitada', function () {
    PuntoVentaHabilitado::asegurar(99, []);

    expect(true)->toBeTrue();
});

it('rechaza un punto que no está habilitado', function () {
    PuntoVentaHabilitado::asegurar(2, [1]);
})->throws(ExcepcionDeDominio::class, 'Ese punto de venta no está habilitado en este taller.');
