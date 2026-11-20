<?php

namespace App\Domain\Economia;

enum TipoPagoMovimiento: string
{
    case Proveedor = 'proveedor';
    case Gasto = 'gasto';
    case Adelanto = 'adelanto';
    case Liquidacion = 'liquidacion';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Proveedor => 'Pago a proveedor',
            self::Gasto => 'Gasto',
            self::Adelanto => 'Adelanto',
            self::Liquidacion => 'Liquidación',
        };
    }
}
