<?php

namespace App\Domain\Economia;

enum NaturalezaMovimiento: string
{
    case VentaTrabajo = 'venta_trabajo';
    case CompraRepuesto = 'compra_repuesto';
    case PagoProveedor = 'pago_proveedor';
    case PagoTrabajador = 'pago_trabajador';
    case GastoOperativo = 'gasto_operativo';
    case Impuesto = 'impuesto';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::VentaTrabajo => 'Venta de trabajo',
            self::CompraRepuesto => 'Compra de repuesto',
            self::PagoProveedor => 'Pago a proveedor',
            self::PagoTrabajador => 'Pago a trabajador',
            self::GastoOperativo => 'Gasto operativo',
            self::Impuesto => 'Impuesto',
            self::Otro => 'Otro',
        };
    }
}
