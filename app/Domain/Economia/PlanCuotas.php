<?php

namespace App\Domain\Economia;

use App\Domain\Dinero;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use Carbon\CarbonInterface;

final class PlanCuotas
{
    /**
     * @return list<array{numero: int, vencimiento: CarbonInterface, monto: Dinero}>
     */
    public static function generar(
        Dinero $total,
        int $cantidad,
        PeriodicidadCuota $periodicidad,
        CarbonInterface $desde,
    ): array {
        if ($cantidad < 1) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'El plan necesita al menos una cuota.',
            );
        }

        $base = intdiv($total->centavos(), $cantidad);
        $resto = $total->centavos() - ($base * $cantidad);
        $cuotas = [];
        $fecha = $desde;

        for ($numero = 1; $numero <= $cantidad; $numero++) {
            $centavos = $base + ($numero === $cantidad ? $resto : 0);
            $cuotas[] = [
                'numero' => $numero,
                'vencimiento' => $fecha,
                'monto' => Dinero::deCentavos($centavos),
            ];
            $fecha = self::siguiente($fecha, $periodicidad);
        }

        return $cuotas;
    }

    private static function siguiente(CarbonInterface $fecha, PeriodicidadCuota $periodicidad): CarbonInterface
    {
        return match ($periodicidad) {
            PeriodicidadCuota::Diaria => $fecha->addDay(),
            PeriodicidadCuota::Semanal => $fecha->addWeek(),
            PeriodicidadCuota::Quincenal => $fecha->addDays(15),
            PeriodicidadCuota::Mensual => $fecha->addMonth(),
        };
    }
}
