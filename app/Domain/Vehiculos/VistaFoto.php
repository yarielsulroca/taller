<?php

namespace App\Domain\Vehiculos;

enum VistaFoto: string
{
    case Delantera = 'delantera';
    case Trasera = 'trasera';
    case LateralIzquierdo = 'lateral_izquierdo';
    case LateralDerecho = 'lateral_derecho';
    case Interior = 'interior';
    case Motor = 'motor';
    case Otra = 'otra';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Delantera => 'Delantera',
            self::Trasera => 'Trasera',
            self::LateralIzquierdo => 'Lateral izquierdo',
            self::LateralDerecho => 'Lateral derecho',
            self::Interior => 'Interior',
            self::Motor => 'Motor',
            self::Otra => 'Otra',
        };
    }
}
