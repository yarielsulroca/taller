<?php

use App\Domain\Fiscal\Cuit;
use App\Domain\Ocr\ParserAfip;

it('extrae campos de una factura AFIP y no inventa lo que falta', function () {
    $cuit = Cuit::deEntero(12_345_678)->numero;
    $texto = <<<TXT
    RAZON SOCIAL: Repuestos Pérez S.A. Domicilio: Calle Falsa 123
    CUIT: {$cuit}
    COD. 011
    FACTURA C
    Punto de Venta: 00001 Comp. Nro: 00001234
    Fecha de Emisión: 11/09/2026
    Importe Neto Gravado: \$ 10.000,00
    IVA 21%: \$ 2.100,00
    Importe Total: \$ 12.100,00
    CAE N° 12345678901234
    TXT;

    $lectura = (new ParserAfip)->parsear($texto);

    expect($lectura->vacio)->toBeFalse()
        ->and($lectura->cuitEmisor)->toBe($cuit)
        ->and($lectura->emisorRazon)->toBe('Repuestos Pérez S.A.')
        ->and($lectura->tipo?->value)->toBe('factura_c')
        ->and($lectura->ptoVenta)->toBe(1)
        ->and($lectura->numero)->toBe(1234)
        ->and($lectura->fecha)->toBe('2026-09-11')
        ->and($lectura->total?->formato())->toBe('12100.00')
        ->and($lectura->iva?->formato())->toBe('2100.00')
        ->and($lectura->cae)->toBe('12345678901234');
});

it('devuelve vacío si no hay al menos tres señales de comprobante', function () {
    $lectura = (new ParserAfip)->parsear('foto borrosa sin datos utiles');

    expect($lectura->vacio)->toBeTrue()
        ->and($lectura->cuitEmisor)->toBeNull()
        ->and($lectura->total)->toBeNull();
});

it('descarta un total en cero', function () {
    $cuit = Cuit::deEntero(87_654_321)->numero;
    $texto = <<<TXT
    CUIT: {$cuit}
    FACTURA A
    Importe Total: \$ 0,00
    TXT;

    $lectura = (new ParserAfip)->parsear($texto);

    expect($lectura->vacio)->toBeFalse()
        ->and($lectura->total)->toBeNull();
});

it('entiende el layout en columnas de una factura C de AFIP', function () {
    $texto = <<<'TXT'
    Fecha de Emisión:
    ORIGINAL
    SULROCA GONZALEZ YARIEL
    29/10/2026
    27963709973
    VRF S.A.
    Punto de Venta: Comp. Nro:00001 00000038
    FACTURACCOD. 011
    Responsable Monotributo
    CUIT: 33711174929
    78200,00
    78200,00
    Subtotal: $
    Importe Otros Tributos: $
    Importe Total: $
    CAE N°:
    Fecha de Vto. de CAE:
    08/11/2026
    86440008706596
    "SULROCA GONZALEZ YARIEL"
    TXT;

    $lectura = (new ParserAfip)->parsear($texto, '33711174929');

    expect($lectura->vacio)->toBeFalse()
        ->and($lectura->cuitEmisor)->toBe('27963709973')
        ->and($lectura->emisorRazon)->toBe('SULROCA GONZALEZ YARIEL')
        ->and($lectura->tipo?->value)->toBe('factura_c')
        ->and($lectura->ptoVenta)->toBe(1)
        ->and($lectura->numero)->toBe(38)
        ->and($lectura->fecha)->toBe('2026-10-29')
        ->and($lectura->total?->formato())->toBe('78200.00')
        ->and($lectura->neto?->formato())->toBe('78200.00')
        ->and($lectura->cae)->toBe('86440008706596');
});
