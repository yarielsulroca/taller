<?php

use App\Domain\Dinero;
use App\Domain\Ordenes\LineaPresupuesto;
use App\Domain\Ordenes\OrigenPieza;
use App\Domain\Ordenes\TipoItem;
use App\Domain\Ordenes\TotalesOT;

it('suma mano de obra al total de la orden', function () {
    $linea = new LineaPresupuesto(
        tipo: TipoItem::ManoObra,
        cantidad: '2',
        precioUnitario: Dinero::de('1500'),
        descuento: Dinero::cero(),
    );

    expect(TotalesOT::de([$linea])->formato())->toBe('3000.00')
        ->and(TotalesOT::hayItemConPrecio([$linea]))->toBeTrue();
});

it('no suma un repuesto del cliente al total', function () {
    $linea = new LineaPresupuesto(
        tipo: TipoItem::Repuesto,
        cantidad: '1',
        precioUnitario: Dinero::de('100'),
        descuento: Dinero::cero(),
        origen: OrigenPieza::Cliente,
    );

    expect($linea->computaEnTotal())->toBeFalse()
        ->and($linea->subtotal()->esCero())->toBeTrue()
        ->and(TotalesOT::hayItemConPrecio([$linea]))->toBeFalse();
});
