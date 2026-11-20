<?php

namespace App\Domain\Economia;

enum TipoComprobante: string
{
    case FacturaA = 'factura_a';
    case FacturaB = 'factura_b';
    case FacturaC = 'factura_c';
    case Ticket = 'ticket';
    case Recibo = 'recibo';
    case NotaCredito = 'nota_credito';
    case NotaDebito = 'nota_debito';
    case Remito = 'remito';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::FacturaA => 'Factura A',
            self::FacturaB => 'Factura B',
            self::FacturaC => 'Factura C',
            self::Ticket => 'Ticket',
            self::Recibo => 'Recibo',
            self::NotaCredito => 'Nota de crédito',
            self::NotaDebito => 'Nota de débito',
            self::Remito => 'Remito',
            self::Otro => 'Otro',
        };
    }

    public function esFiscal(): bool
    {
        return in_array($this, [self::FacturaA, self::FacturaB, self::FacturaC], true);
    }
}
