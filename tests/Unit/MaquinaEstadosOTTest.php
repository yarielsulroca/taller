<?php

use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Ordenes\EstadoOT;
use App\Domain\Ordenes\MaquinaEstadosOT;

it('permite el flujo principal de la orden', function () {
    expect(MaquinaEstadosOT::puede(EstadoOT::Iniciado, EstadoOT::Revision))->toBeTrue()
        ->and(MaquinaEstadosOT::puede(EstadoOT::Revision, EstadoOT::Presupuestado))->toBeTrue()
        ->and(MaquinaEstadosOT::puede(EstadoOT::Presupuestado, EstadoOT::EnTaller))->toBeTrue()
        ->and(MaquinaEstadosOT::puede(EstadoOT::EnTaller, EstadoOT::PendientePago))->toBeTrue()
        ->and(MaquinaEstadosOT::puede(EstadoOT::PendientePago, EstadoOT::Cobrado))->toBeTrue()
        ->and(MaquinaEstadosOT::puede(EstadoOT::Cobrado, EstadoOT::Entregado))->toBeTrue()
        ->and(MaquinaEstadosOT::puede(EstadoOT::Entregado, EstadoOT::Cerrada))->toBeTrue();
});

it('permite reabrir una orden cerrada a pendiente de pago', function () {
    expect(MaquinaEstadosOT::puede(EstadoOT::Cerrada, EstadoOT::PendientePago))->toBeTrue();
});

it('rechaza un salto de estado inválido', function () {
    MaquinaEstadosOT::asegurar(EstadoOT::Iniciado, EstadoOT::Cerrada);
})->throws(ExcepcionDeDominio::class, 'No se puede pasar de Iniciado a Cerrada.');

it('sugiere el siguiente paso del camino feliz', function () {
    expect(MaquinaEstadosOT::siguienteSugerido(EstadoOT::Iniciado))->toBe(EstadoOT::Revision)
        ->and(MaquinaEstadosOT::siguienteSugerido(EstadoOT::Presupuestado))->toBe(EstadoOT::EnTaller)
        ->and(MaquinaEstadosOT::siguienteSugerido(EstadoOT::PendientePago))->toBeNull()
        ->and(MaquinaEstadosOT::esManual(EstadoOT::Cobrado))->toBeFalse()
        ->and(MaquinaEstadosOT::camposPara(EstadoOT::Presupuestado, EstadoOT::EnTaller))->toBe([
            'aprobacion_quien',
            'aprobacion_canal',
        ]);
});
