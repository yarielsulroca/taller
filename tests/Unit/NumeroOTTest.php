<?php

use App\Domain\Ordenes\NumeroOT;

it('emite el primer número del período y el siguiente', function () {
    $ahora = new DateTimeImmutable('2026-10-29');

    expect(NumeroOT::siguiente(null, $ahora)->valor)->toBe('OT-2610-0001')
        ->and(NumeroOT::siguiente('OT-2610-0001', $ahora)->valor)->toBe('OT-2610-0002');
});

it('reinicia la secuencia si el último número es de otro mes', function () {
    $ahora = new DateTimeImmutable('2026-11-01');

    expect(NumeroOT::siguiente('OT-2610-0042', $ahora)->valor)->toBe('OT-2611-0001');
});
