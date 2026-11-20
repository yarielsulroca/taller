<?php

namespace App\Domain\Roles;

enum Rol: string
{
    case Admin = 'admin';
    case Administracion = 'administracion';
    case JefeTaller = 'jefe_taller';
    case Mecanico = 'mecanico';
    case Recepcion = 'recepcion';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Administracion => 'Administración',
            self::JefeTaller => 'Jefe de taller',
            self::Mecanico => 'Mecánico',
            self::Recepcion => 'Recepción',
        };
    }
}
