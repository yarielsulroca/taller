<?php

namespace App\Domain\Economia;

enum MedioPago: string
{
    case Efectivo = 'efectivo';
    case Transferencia = 'transferencia';
    case MercadoPago = 'mercado_pago';
    case Tarjeta = 'tarjeta';
    case Cheque = 'cheque';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Efectivo => 'Efectivo',
            self::Transferencia => 'Transferencia',
            self::MercadoPago => 'Mercado Pago',
            self::Tarjeta => 'Tarjeta',
            self::Cheque => 'Cheque',
        };
    }

    public function esEfectivo(): bool
    {
        return $this === self::Efectivo;
    }
}
