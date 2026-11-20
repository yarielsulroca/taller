<?php

namespace App\Actions\Notificaciones;

use App\Actions\Vencimientos\AvisarVencimientos;
use App\Actions\Vencimientos\GenerarVencimientos;
use App\Domain\Economia\EstadoComprobante;
use App\Domain\Economia\EstadoCuota;
use App\Domain\Notificaciones\TipoNotificacion;
use App\Models\Comprobante;
use App\Models\Cuota;
use App\Models\Movimiento;

final class ChequearCumplimiento
{
    public function __construct(
        private Notificar $notificar,
        private GenerarVencimientos $generarVencimientos,
        private AvisarVencimientos $avisarVencimientos,
    ) {}

    public function handle(): int
    {
        $creadas = 0;
        $creadas += $this->cuotasVencidas();
        $creadas += $this->comprobantesPendientes();
        $creadas += $this->adelantosPendientes();
        $this->generarVencimientos->handle();
        $creadas += $this->avisarVencimientos->handle();

        return $creadas;
    }

    private function cuotasVencidas(): int
    {
        $cuotas = Cuota::query()
            ->whereIn('estado', [EstadoCuota::Pendiente->value, EstadoCuota::Parcial->value])
            ->whereDate('fecha_vencimiento', '<', now()->toDateString())
            ->get();

        $cuenta = 0;

        foreach ($cuotas as $cuota) {
            $cuota->forceFill(['estado' => EstadoCuota::Vencida])->save();
            $this->avisarRoles(
                TipoNotificacion::CuotaVencida,
                'La cuota #'.$cuota->numero.' del taller venció el '.$cuota->fecha_vencimiento->toDateString().'.',
                'cuota',
                $cuota->id,
            );
            $cuenta++;
        }

        return $cuenta;
    }

    private function comprobantesPendientes(): int
    {
        $dias = max(1, (int) config('taller.comprobante_pendiente_dias', 3));
        $limite = now()->subDays($dias);
        $cuenta = 0;

        $comprobantes = Comprobante::query()
            ->where('estado', EstadoComprobante::Pendiente->value)
            ->where('created_at', '<=', $limite)
            ->get();

        foreach ($comprobantes as $comprobante) {
            $this->avisarRoles(
                TipoNotificacion::FacturaPendiente,
                'El comprobante '.$comprobante->emisor_razon.' del '.$comprobante->fecha->toDateString().' sigue pendiente.',
                'comprobante',
                $comprobante->id,
            );
            $cuenta++;
        }

        return $cuenta;
    }

    private function adelantosPendientes(): int
    {
        $adelantos = Movimiento::query()
            ->where('es_adelanto', true)
            ->whereNull('descontado_en_id')
            ->get();

        $cuenta = 0;

        foreach ($adelantos as $adelanto) {
            $this->avisarRoles(
                TipoNotificacion::AdelantoPendiente,
                'Hay un adelanto de '.$adelanto->fecha->toDateString().' sin descontar.',
                'movimiento',
                $adelanto->id,
            );
            $cuenta++;
        }

        return $cuenta;
    }

    private function avisarRoles(TipoNotificacion $tipo, string $mensaje, string $referenciaTipo, int $referenciaId): void
    {
        $this->notificar->aDestinatarios($tipo, $mensaje, $referenciaTipo, $referenciaId);
    }
}
