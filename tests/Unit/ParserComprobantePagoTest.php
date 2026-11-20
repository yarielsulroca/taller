<?php

use App\Domain\Ocr\ParserComprobantePago;

it('lee un comprobante de transferencia de Mercado Pago', function () {
    $texto = <<<'TXT'
    mercado pago
    Comprobante de transferencia
    4/noviembre/2026 a las 15:00.
    $ 93.000
    Yariel Sulroca Gonzalez
    Motivo: Varios
    Origen y destino | Misma titularidad
    Mercado Pago
    CVU: 0000003100055316489010
    CUIT/CUIL: 27-96370997-3
    Banco De Galicia
    CBU: 0070118730004187558223
    N.º de operación de Mercado Pago
    187750974066
    TXT;

    $lectura = (new ParserComprobantePago)->parsear($texto);

    expect($lectura->vacio)->toBeFalse()
        ->and($lectura->medio?->value)->toBe('mercado_pago')
        ->and($lectura->monto?->formato())->toBe('93000.00')
        ->and($lectura->fecha)->toBe('2026-11-04')
        ->and($lectura->operacion)->toBe('187750974066')
        ->and($lectura->contraparte)->toBe('Yariel Sulroca Gonzalez');
});

it('lee un comprobante de pago de servicio Mercado Pago', function () {
    $texto = <<<'TXT'
    mercado pago
    Comprobante de pago
    Jueves, 5 de noviembre de 2026, 13:20.
    $ 112.839,37
    Telecentro
    N.º de operación de Mercado Pago
    187929729004
    Persona que pagó
    Yariel Sulroca
    Medio de pago
    Tarjeta de crédito
    Transacción aceptada
    TXT;

    $lectura = (new ParserComprobantePago)->parsear($texto);

    expect($lectura->vacio)->toBeFalse()
        ->and($lectura->medio?->value)->toBe('tarjeta')
        ->and($lectura->monto?->formato())->toBe('112839.37')
        ->and($lectura->fecha)->toBe('2026-11-05')
        ->and($lectura->contraparte)->toBe('Telecentro')
        ->and($lectura->operacion)->toBe('187929729004');
});

it('lee un comprobante de transferencia bancaria Santander', function () {
    $texto = <<<'TXT'
    bsantander
    Comprobante de transferencia 21-10-2026 14:13
    Estado : procesada
    Datos de transferencia
    Importe $ 133.802,81
    Fecha de ejecución 21/10/2026
    Concepto Factura
    Número de comprobante 95598868
    Datos de quien recibe la transferencia
    Nombre o razón social Yariel Sulroca Gonzalez
    CBU 0000003100055316489010
    CUIT o CUIL 27-96370997-3
    Entidad financiera MERCADO LIBRE S.R.L
    Datos de quien realizó la transferencia
    Nombre o razón social CONS DE COP SUIPACHA 1330
    CUIT 30-54061482-9
    Banco Santander Argentina S.A.
    TXT;

    $lectura = (new ParserComprobantePago)->parsear($texto);

    expect($lectura->vacio)->toBeFalse()
        ->and($lectura->medio?->value)->toBe('transferencia')
        ->and($lectura->monto?->formato())->toBe('133802.81')
        ->and($lectura->fecha)->toBe('2026-10-21')
        ->and($lectura->operacion)->toBe('95598868')
        ->and($lectura->contraparte)->toBe('Yariel Sulroca Gonzalez')
        ->and($lectura->origen)->toBe('banco_santander');
});

it('devuelve vacío si no parece un comprobante de pago', function () {
    $lectura = (new ParserComprobantePago)->parsear('foto de un auto en el taller');

    expect($lectura->vacio)->toBeTrue()
        ->and($lectura->monto)->toBeNull();
});
