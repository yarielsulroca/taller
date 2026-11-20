<?php

namespace App\Domain\Fiscal;

enum CondicionIva: string
{
    case ResponsableInscripto = 'ri';
    case Exento = 'exento';
    case ConsumidorFinal = 'cf';
    case Monotributo = 'monotributo';
    case NoCategorizado = 'no_categorizado';
    case ProveedorExterior = 'proveedor_exterior';
    case ClienteExterior = 'cliente_exterior';
    case Liberado = 'liberado';
    case MonotributoSocial = 'monotributo_social';
    case NoAlcanzado = 'no_alcanzado';
    case MonotributoPromovido = 'monotributo_promovido';

    public function etiqueta(): string
    {
        return match ($this) {
            self::ResponsableInscripto => 'IVA Responsable Inscripto',
            self::Exento => 'IVA Sujeto Exento',
            self::ConsumidorFinal => 'Consumidor Final',
            self::Monotributo => 'Responsable Monotributo',
            self::NoCategorizado => 'Sujeto No Categorizado',
            self::ProveedorExterior => 'Proveedor del Exterior',
            self::ClienteExterior => 'Cliente del Exterior',
            self::Liberado => 'IVA Liberado - Ley N° 19.640',
            self::MonotributoSocial => 'Monotributista Social',
            self::NoAlcanzado => 'IVA No Alcanzado',
            self::MonotributoPromovido => 'Monotributista Trabajador Independiente Promovido',
        };
    }

    public function emiteSoloC(): bool
    {
        return in_array($this, [
            self::Monotributo,
            self::MonotributoSocial,
            self::MonotributoPromovido,
            self::ConsumidorFinal,
            self::NoCategorizado,
        ], true);
    }

    public function emiteSoloB(): bool
    {
        return in_array($this, [
            self::Exento,
            self::NoAlcanzado,
            self::Liberado,
            self::ProveedorExterior,
            self::ClienteExterior,
        ], true);
    }

    public function esResponsableInscripto(): bool
    {
        return $this === self::ResponsableInscripto;
    }
}
