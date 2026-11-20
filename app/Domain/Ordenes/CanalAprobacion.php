<?php

namespace App\Domain\Ordenes;

enum CanalAprobacion: string
{
    case Presencial = 'presencial';
    case Telefono = 'telefono';
    case Whatsapp = 'whatsapp';
    case Email = 'email';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Presencial => 'Presencial',
            self::Telefono => 'Teléfono',
            self::Whatsapp => 'WhatsApp',
            self::Email => 'Email',
        };
    }
}
