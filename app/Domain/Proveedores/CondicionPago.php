<?php

namespace App\Domain\Proveedores;

enum CondicionPago: string
{
    case Contado = 'contado';
    case CuentaCorriente = 'cta_cte';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Contado => 'Contado',
            self::CuentaCorriente => 'Cuenta corriente',
        };
    }
}
