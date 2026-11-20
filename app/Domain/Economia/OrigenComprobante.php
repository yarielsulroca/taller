<?php

namespace App\Domain\Economia;

enum OrigenComprobante: string
{
    case Taller = 'taller';
    case Cliente = 'cliente';
    case Proveedor = 'proveedor';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Taller => 'Taller',
            self::Cliente => 'Cliente',
            self::Proveedor => 'Proveedor',
        };
    }
}
