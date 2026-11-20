<?php

namespace App\Domain\Periodos;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Models\PeriodoCerrado;
use Carbon\CarbonInterface;

/**
 * RN-074 / RA-035: un período cerrado del taller bloquea escritura sobre sus movimientos.
 * Cada taller tiene su propio cierre; el de uno no afecta a otro.
 */
final class AsegurarPeriodoAbierto
{
    public static function para(int $tallerId, CarbonInterface|string $fecha): void
    {
        $dia = is_string($fecha) ? $fecha : $fecha->toDateString();

        $cerrado = PeriodoCerrado::query()
            ->where('taller_id', $tallerId)
            ->whereNull('reabierto_en')
            ->whereDate('desde', '<=', $dia)
            ->whereDate('hasta', '>=', $dia)
            ->orderByDesc('id')
            ->first();

        if (! $cerrado instanceof PeriodoCerrado) {
            return;
        }

        throw ExcepcionDeDominio::de(
            CodigoError::PeriodoCerrado,
            sprintf(
                'El período del %s al %s de ese taller está cerrado. No se puede modificar.',
                $cerrado->desde->format('d/m/Y'),
                $cerrado->hasta->format('d/m/Y'),
            ),
        );
    }
}
