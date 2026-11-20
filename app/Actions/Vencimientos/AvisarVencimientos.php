<?php

namespace App\Actions\Vencimientos;

use App\Actions\Notificaciones\Notificar;
use App\Domain\Dinero;
use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Vencimientos\EstadoVencimiento;
use App\Domain\Vencimientos\SeveridadVencimiento;
use App\Models\Vencimiento;
use Carbon\CarbonInterface;

/**
 * Re-lanza el aviso de cada vencimiento pendiente en cada pasada del job (RN-123).
 */
final class AvisarVencimientos
{
    public const string REFERENCIA = 'vencimiento';

    public function __construct(private Notificar $notificar) {}

    public function handle(?CarbonInterface $hoy = null): int
    {
        $hoy = $hoy ?? now();
        $cuenta = 0;

        $pendientes = Vencimiento::query()
            ->with('taller')
            ->where('estado', EstadoVencimiento::Pendiente->value)
            ->orderBy('fecha_vencimiento')
            ->get();

        foreach ($pendientes as $vencimiento) {
            $severidad = SeveridadVencimiento::para($vencimiento->fecha_vencimiento, $hoy);
            $mensaje = sprintf(
                '%s (%s) %s el %s por $ %s.',
                $vencimiento->concepto,
                $vencimiento->taller->razon_social,
                $severidad === 'urgente' ? 'venció' : 'vence',
                $vencimiento->fecha_vencimiento->format('d/m/Y'),
                Dinero::deCentavos($vencimiento->monto_centavos)->formato(),
            );

            $this->notificar->relanzarADestinatarios(
                TipoNotificacion::VencimientoPendiente,
                $mensaje,
                self::REFERENCIA,
                $vencimiento->id,
                $severidad,
            );

            $cuenta++;
        }

        return $cuenta;
    }
}
