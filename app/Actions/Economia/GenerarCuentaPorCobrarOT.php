<?php

namespace App\Actions\Economia;

use App\Actions\Notificaciones\Notificar;
use App\Domain\Dinero;
use App\Domain\Economia\EstadoCuota;
use App\Domain\Economia\EstadoMovimiento;
use App\Domain\Economia\OrigenCuota;
use App\Domain\Economia\SignoMovimiento;
use App\Domain\Notificaciones\TipoNotificacion;
use App\Models\Cuota;
use App\Models\Movimiento;
use App\Models\OrdenTrabajo;

/**
 * Cuenta por cobrar automática de la OT al validar el cierre (RN-133).
 * Una sola cuota de contado, en el taller de la OT, por el total; los cobros ya comprobados
 * (anticipos) quedan imputados. Si se reabre y cambia el total, se recalcula.
 */
final class GenerarCuentaPorCobrarOT
{
    public const string REFERENCIA = 'orden';

    public function __construct(private Notificar $notificar) {}

    public function handle(OrdenTrabajo $orden, bool $avisar = true): Cuota
    {
        $cuota = self::cuotaDe($orden->id, true);

        if (! $cuota instanceof Cuota) {
            $cuota = new Cuota([
                'taller_id' => $orden->taller_id,
                'origen' => OrigenCuota::Cobro,
                'referencia_tipo' => self::REFERENCIA,
                'referencia_id' => $orden->id,
                'numero' => 1,
                'fecha_vencimiento' => now()->toDateString(),
            ]);
        }

        $cobrado = self::cobradoCentavos($orden->id);
        $cuota->monto_centavos = $orden->total_centavos;
        $cuota->monto_pagado_centavos = min($cobrado, $orden->total_centavos);
        $cuota->estado = self::estadoSegunSaldo($cuota->monto_centavos, $cuota->monto_pagado_centavos);
        $cuota->save();

        $saldo = $cuota->saldoCentavos();

        if ($saldo <= 0) {
            $this->notificar->apagar(TipoNotificacion::CobroPendiente, self::REFERENCIA, $orden->id);

            return $cuota;
        }

        if ($avisar) {
            $orden->loadMissing('cliente');
            $mensaje = sprintf(
                'La %s de %s quedó lista para cobrar: faltan $ %s.',
                $orden->numero,
                $orden->cliente->nombre,
                Dinero::deCentavos($saldo)->formato(),
            );

            $this->notificar->relanzarADestinatarios(
                TipoNotificacion::CobroPendiente,
                $mensaje,
                self::REFERENCIA,
                $orden->id,
            );
        }

        return $cuota;
    }

    public static function cuotaDe(int $ordenId, bool $bloquear = false): ?Cuota
    {
        return Cuota::query()
            ->where('referencia_tipo', self::REFERENCIA)
            ->where('referencia_id', $ordenId)
            ->where('estado', '!=', EstadoCuota::Anulada->value)
            ->when($bloquear, fn ($consulta) => $consulta->lockForUpdate())
            ->orderBy('id')
            ->first();
    }

    /**
     * Efectivo más retenciones de los cobros comprobados contra la OT.
     */
    public static function cobradoCentavos(int $ordenId): int
    {
        return (int) Movimiento::query()
            ->where('orden_id', $ordenId)
            ->where('signo', SignoMovimiento::Ingreso->value)
            ->where('estado', EstadoMovimiento::Comprobado->value)
            ->selectRaw('coalesce(sum(monto_centavos + retenciones_centavos), 0) as total')
            ->value('total');
    }

    public static function estadoSegunSaldo(int $monto, int $pagado): EstadoCuota
    {
        if ($pagado >= $monto) {
            return EstadoCuota::Pagada;
        }

        if ($pagado > 0) {
            return EstadoCuota::Parcial;
        }

        return EstadoCuota::Pendiente;
    }
}
