<?php

use App\Domain\Roles\Permisos;
use App\Domain\Roles\Rol;

it('suma acciones cuando el usuario tiene varios roles', function () {
    $roles = [Rol::Mecanico, Rol::Recepcion];

    expect(Permisos::puede($roles, Rol::Recepcion))->toBeTrue()
        ->and(Permisos::puede($roles, Rol::Mecanico))->toBeTrue()
        ->and(Permisos::puede($roles, Rol::Admin))->toBeFalse();
});

it('oculta importes si falta admin, administración o jefe de taller', function () {
    expect(Permisos::puedeVerImportes([Rol::Mecanico, Rol::Recepcion]))->toBeFalse()
        ->and(Permisos::puedeVerImportes([Rol::JefeTaller]))->toBeTrue()
        ->and(Permisos::puedeVerImportes([Rol::Admin]))->toBeTrue();
});

it('marca mecánico puro sólo cuando todos los roles son mecánico', function () {
    expect(Permisos::esSoloMecanico([Rol::Mecanico]))->toBeTrue()
        ->and(Permisos::esSoloMecanico([Rol::Mecanico, Rol::Recepcion]))->toBeFalse()
        ->and(Permisos::esSoloMecanico([]))->toBeFalse();
});

it('deja la contabilidad fuera del mecánico puro', function () {
    expect(Permisos::accederContabilidad([Rol::Mecanico]))->toBeFalse()
        ->and(Permisos::accederContabilidad([Rol::Recepcion]))->toBeTrue();
});

it('reserva el alta de clientes a admin, administración y recepción', function () {
    expect(Permisos::gestionarClientes([Rol::Recepcion]))->toBeTrue()
        ->and(Permisos::gestionarClientes([Rol::JefeTaller]))->toBeFalse()
        ->and(Permisos::gestionarTrabajadores([Rol::Admin]))->toBeTrue()
        ->and(Permisos::gestionarTrabajadores([Rol::Administracion]))->toBeFalse()
        ->and(Permisos::gestionarArca([Rol::Admin]))->toBeTrue()
        ->and(Permisos::gestionarArca([Rol::Administracion]))->toBeFalse()
        ->and(Permisos::cerrarPeriodo([Rol::Admin]))->toBeTrue()
        ->and(Permisos::cerrarPeriodo([Rol::Administracion]))->toBeFalse()
        ->and(Permisos::verAuditoria([Rol::Admin]))->toBeTrue()
        ->and(Permisos::verAuditoria([Rol::Administracion]))->toBeFalse()
        ->and(Permisos::gestionarFiscal([Rol::Administracion]))->toBeTrue();
});
