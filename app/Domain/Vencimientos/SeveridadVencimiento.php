<?php

namespace App\Domain\Vencimientos;

use Carbon\CarbonInterface;

/**
 * Advertencia antes de la fecha; crítico desde el día del vencimiento (RN-123).
 */
final class SeveridadVencimiento
{
    public static function para(CarbonInterface $fechaVencimiento, CarbonInterface $hoy): string
    {
        return $fechaVencimiento->startOfDay()->lte($hoy->copy()->startOfDay()) ? 'urgente' : 'aviso';
    }
}
