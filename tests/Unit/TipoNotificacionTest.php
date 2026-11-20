<?php

use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Roles\Rol;

it('asigna roles operativos y contables sin mezclarlos', function () {
    expect(TipoNotificacion::OtSinAsignar->rolesDestino())
        ->toBe([Rol::Admin, Rol::JefeTaller])
        ->and(TipoNotificacion::OtCambioEstado->rolesDestino())
        ->toBe([Rol::Admin, Rol::JefeTaller, Rol::Mecanico, Rol::Recepcion])
        ->and(TipoNotificacion::OtEnTrabajo->rolesDestino())
        ->toBe([Rol::Admin, Rol::JefeTaller, Rol::Mecanico, Rol::Recepcion])
        ->and(TipoNotificacion::CobroPendiente->rolesDestino())
        ->toBe([Rol::Admin, Rol::Administracion])
        ->and(TipoNotificacion::CuotaVencida->rolesDestino())
        ->toBe([Rol::Admin, Rol::Administracion])
        ->and(TipoNotificacion::VencimientoPendiente->rolesDestino())
        ->toBe([Rol::Admin, Rol::Administracion]);
});

it('oculta avisos contables al mecánico y operativos a administración', function () {
    expect(TipoNotificacion::CobroPendiente->esVisiblePara([Rol::Mecanico]))->toBeFalse()
        ->and(TipoNotificacion::VencimientoPendiente->esVisiblePara([Rol::Mecanico]))->toBeFalse()
        ->and(TipoNotificacion::OtEnTrabajo->esVisiblePara([Rol::Mecanico]))->toBeTrue()
        ->and(TipoNotificacion::OtCambioEstado->esVisiblePara([Rol::Administracion]))->toBeFalse()
        ->and(TipoNotificacion::CobroPendiente->esVisiblePara([Rol::Administracion]))->toBeTrue()
        ->and(TipoNotificacion::OtSinAsignar->esVisiblePara([Rol::JefeTaller]))->toBeTrue()
        ->and(TipoNotificacion::CuotaVencida->esVisiblePara([Rol::JefeTaller]))->toBeFalse();
});

it('suma permisos cuando el usuario tiene varios roles', function () {
    $tipos = TipoNotificacion::tiposVisiblesPara([Rol::Mecanico, Rol::Administracion]);

    expect($tipos)->toContain(TipoNotificacion::OtEnTrabajo)
        ->and($tipos)->toContain(TipoNotificacion::CobroPendiente)
        ->and($tipos)->not->toContain(TipoNotificacion::OtSinAsignar);
});
