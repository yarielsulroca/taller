<?php

namespace App\Domain\Vencimientos;

use App\Domain\Personal\PeriodicidadPago;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Fechas de vencimiento de gastos fijos (RN-121) y cierres de período de sueldos (RN-122).
 * Puro: sin I/O, sin reloj implícito.
 */
final class CalendarioVencimientos
{
    /** Días hacia atrás a partir de los cuales ya no se generan vencimientos (RN-123). */
    public const int DIAS_ATRAS = 7;

    /**
     * Fechas de vencimiento de un gasto fijo dentro de [$desde, $hasta], respetando inicio y fin.
     *
     * @return list<CarbonImmutable>
     */
    public static function fechasGasto(
        PeriodicidadGasto $periodicidad,
        int $diaVencimiento,
        CarbonInterface $inicio,
        ?CarbonInterface $fin,
        CarbonInterface $desde,
        CarbonInterface $hasta,
    ): array {
        $inicio = CarbonImmutable::instance($inicio)->startOfDay();
        $fin = $fin === null ? null : CarbonImmutable::instance($fin)->startOfDay();
        $desde = CarbonImmutable::instance($desde)->startOfDay();
        $hasta = CarbonImmutable::instance($hasta)->startOfDay();

        if ($hasta->lt($desde)) {
            return [];
        }

        $piso = $inicio->gt($desde) ? $inicio : $desde;
        $techo = $fin !== null && $fin->lt($hasta) ? $fin : $hasta;

        if ($techo->lt($piso)) {
            return [];
        }

        $candidatas = match ($periodicidad) {
            // Semanal: el día de vencimiento es día de semana (1 = lunes … 7 = domingo).
            PeriodicidadGasto::Semanal => self::semanales($diaVencimiento % 7, $piso, $techo),
            PeriodicidadGasto::Quincenal => self::quincenales($piso, $techo),
            default => self::mensuales($periodicidad, $diaVencimiento, $inicio, $piso, $techo),
        };

        return array_values(array_filter(
            $candidatas,
            fn (CarbonImmutable $fecha): bool => $fecha->between($piso, $techo),
        ));
    }

    /**
     * Cierres de período de sueldo dentro de [$desde, $hasta]; por jornal no genera.
     *
     * @return list<CarbonImmutable>
     */
    public static function cierresSueldo(
        PeriodicidadPago $periodicidad,
        CarbonInterface $desde,
        CarbonInterface $hasta,
    ): array {
        $desde = CarbonImmutable::instance($desde)->startOfDay();
        $hasta = CarbonImmutable::instance($hasta)->startOfDay();

        if ($hasta->lt($desde)) {
            return [];
        }

        $cierres = match ($periodicidad) {
            PeriodicidadPago::Semanal => self::semanales(CarbonInterface::SATURDAY, $desde, $hasta),
            PeriodicidadPago::Quincenal => self::quincenales($desde, $hasta),
            PeriodicidadPago::Mensual => self::finesDeMes($desde, $hasta),
            PeriodicidadPago::PorJornal => [],
        };

        return array_values(array_filter(
            $cierres,
            fn (CarbonImmutable $fecha): bool => $fecha->between($desde, $hasta),
        ));
    }

    /**
     * Período que cierra en $cierre según la periodicidad del trabajador.
     *
     * @return array{desde: CarbonImmutable, hasta: CarbonImmutable}
     */
    public static function periodoSueldo(PeriodicidadPago $periodicidad, CarbonInterface $cierre): array
    {
        $cierre = CarbonImmutable::instance($cierre)->startOfDay();

        $desde = match ($periodicidad) {
            PeriodicidadPago::Semanal => $cierre->subDays(5),
            PeriodicidadPago::Quincenal => $cierre->day <= 15 ? $cierre->startOfMonth() : $cierre->setDay(16),
            PeriodicidadPago::Mensual, PeriodicidadPago::PorJornal => $cierre->startOfMonth(),
        };

        return ['desde' => $desde, 'hasta' => $cierre];
    }

    /**
     * Día de vencimiento dentro de un mes: si el mes no lo tiene, es el último día (RN-121).
     */
    public static function diaEnMes(CarbonImmutable $mes, int $dia): CarbonImmutable
    {
        $ultimo = $mes->endOfMonth()->day;

        return $mes->startOfMonth()->setDay(min(max(1, $dia), $ultimo))->startOfDay();
    }

    /**
     * @return list<CarbonImmutable>
     */
    private static function semanales(int $diaSemana, CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $diaSemana = max(0, min(6, $diaSemana));
        $fecha = $desde->dayOfWeek === $diaSemana ? $desde : $desde->next($diaSemana);
        $fechas = [];

        while ($fecha->lte($hasta)) {
            $fechas[] = $fecha;
            $fecha = $fecha->addWeek();
        }

        return $fechas;
    }

    /**
     * @return list<CarbonImmutable>
     */
    private static function quincenales(CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $mes = $desde->startOfMonth();
        $fechas = [];

        while ($mes->lte($hasta)) {
            $fechas[] = $mes->setDay(15)->startOfDay();
            $fechas[] = $mes->endOfMonth()->startOfDay();
            $mes = $mes->addMonth();
        }

        return $fechas;
    }

    /**
     * @return list<CarbonImmutable>
     */
    private static function finesDeMes(CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $mes = $desde->startOfMonth();
        $fechas = [];

        while ($mes->lte($hasta)) {
            $fechas[] = $mes->endOfMonth()->startOfDay();
            $mes = $mes->addMonth();
        }

        return $fechas;
    }

    /**
     * Vencimientos mensuales, bimestrales, trimestrales o anuales anclados al mes de inicio.
     *
     * @return list<CarbonImmutable>
     */
    private static function mensuales(
        PeriodicidadGasto $periodicidad,
        int $diaVencimiento,
        CarbonImmutable $inicio,
        CarbonImmutable $desde,
        CarbonImmutable $hasta,
    ): array {
        $paso = $periodicidad->meses() ?? 1;
        $mes = $inicio->startOfMonth();
        $fechas = [];

        while ($mes->lte($hasta)) {
            $fecha = self::diaEnMes($mes, $diaVencimiento);

            if ($fecha->gte($desde) && $fecha->lte($hasta)) {
                $fechas[] = $fecha;
            }

            $mes = $mes->addMonthsNoOverflow($paso);
        }

        return $fechas;
    }
}
