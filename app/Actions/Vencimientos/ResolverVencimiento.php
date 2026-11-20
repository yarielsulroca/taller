<?php

namespace App\Actions\Vencimientos;

use App\Actions\Economia\RegistrarPago;
use App\Actions\Notificaciones\Notificar;
use App\Domain\Economia\TipoPagoMovimiento;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Vencimientos\EstadoVencimiento;
use App\Domain\Vencimientos\OrigenVencimiento;
use App\Models\User;
use App\Models\Vencimiento;
use Illuminate\Support\Facades\DB;

/**
 * Un vencimiento se resuelve pagando (gasto → gasto operativo; sueldo → liquidación con
 * descuento de adelantos) u omitiendo con motivo. Al resolverse se apagan sus avisos (RN-123).
 */
final class ResolverVencimiento
{
    public function __construct(
        private RegistrarPago $registrarPago,
        private Notificar $notificar,
    ) {}

    /**
     * @param  array<string, mixed>  $datos  monto, medio, fecha, adjunto, observaciones, rubro_id, tipo_pago_id
     */
    public function pagar(Vencimiento $vencimiento, array $datos, User $usuario): Vencimiento
    {
        return DB::transaction(function () use ($vencimiento, $datos, $usuario): Vencimiento {
            $vencimiento = $this->bloquearPendiente($vencimiento);

            $pago = [
                'taller_id' => $vencimiento->taller_id,
                'fecha' => $datos['fecha'] ?? now()->toDateString(),
                'monto' => (string) $datos['monto'],
                'medio' => (string) $datos['medio'],
                'adjunto' => $datos['adjunto'] ?? null,
                'observaciones' => trim((string) ($datos['observaciones'] ?? '')) !== ''
                    ? trim((string) $datos['observaciones'])
                    : $vencimiento->concepto,
                'tipo_pago_id' => $datos['tipo_pago_id'] ?? null,
                'usuario_id' => $usuario->id,
            ];

            if ($vencimiento->origen === OrigenVencimiento::Sueldo) {
                $pago['tipo'] = TipoPagoMovimiento::Liquidacion->value;
                $pago['trabajador_id'] = $vencimiento->trabajador_id;
            } else {
                $vencimiento->loadMissing('gastoFijo');
                $pago['tipo'] = TipoPagoMovimiento::Gasto->value;
                $pago['rubro_id'] = $datos['rubro_id'] ?? $vencimiento->gastoFijo?->rubro_id;
            }

            $movimiento = $this->registrarPago->handle($pago);

            $vencimiento->forceFill([
                'estado' => EstadoVencimiento::Pagado,
                'movimiento_id' => $movimiento->id,
                'resuelto_por' => $usuario->id,
                'resuelto_en' => now(),
            ])->save();

            $this->notificar->apagar(TipoNotificacion::VencimientoPendiente, AvisarVencimientos::REFERENCIA, $vencimiento->id);

            return $vencimiento;
        });
    }

    public function omitir(Vencimiento $vencimiento, string $motivo, User $usuario): Vencimiento
    {
        return DB::transaction(function () use ($vencimiento, $motivo, $usuario): Vencimiento {
            $vencimiento = $this->bloquearPendiente($vencimiento);
            $motivo = trim($motivo);

            if ($motivo === '') {
                throw ExcepcionDeDominio::de(
                    CodigoError::SolicitudInvalida,
                    'Para omitir un vencimiento hay que indicar el motivo.',
                );
            }

            $vencimiento->forceFill([
                'estado' => EstadoVencimiento::Omitido,
                'motivo_omision' => $motivo,
                'resuelto_por' => $usuario->id,
                'resuelto_en' => now(),
            ])->save();

            $this->notificar->apagar(TipoNotificacion::VencimientoPendiente, AvisarVencimientos::REFERENCIA, $vencimiento->id);

            return $vencimiento;
        });
    }

    private function bloquearPendiente(Vencimiento $vencimiento): Vencimiento
    {
        $vencimiento = Vencimiento::query()->lockForUpdate()->findOrFail($vencimiento->id);

        if ($vencimiento->estado->estaResuelto()) {
            throw ExcepcionDeDominio::de(
                CodigoError::EstadoInvalido,
                'Ese vencimiento ya está resuelto.',
            );
        }

        return $vencimiento;
    }
}
