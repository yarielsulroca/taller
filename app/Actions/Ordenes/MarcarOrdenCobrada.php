<?php

namespace App\Actions\Ordenes;

use App\Actions\Economia\GenerarCuentaPorCobrarOT;
use App\Actions\Notificaciones\Notificar;
use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Ordenes\EstadoOT;
use App\Models\OrdenTrabajo;
use App\Models\TransicionOT;

/**
 * Al saldarse la cuenta por cobrar, la OT pasa sola a `cobrado` y se apagan los avisos (RN-133).
 */
final class MarcarOrdenCobrada
{
    public function __construct(private Notificar $notificar) {}

    public function handle(OrdenTrabajo $orden, ?int $usuarioId): void
    {
        if ($orden->estado !== EstadoOT::PendientePago) {
            return;
        }

        $desde = $orden->estado;
        $orden->estado = EstadoOT::Cobrado;
        $orden->version = $orden->version + 1;
        $orden->save();

        TransicionOT::query()->create([
            'orden_id' => $orden->id,
            'user_id' => $usuarioId,
            'desde' => $desde,
            'hacia' => EstadoOT::Cobrado,
            'motivo' => 'Cuenta por cobrar saldada.',
            'created_at' => now(),
        ]);

        $this->notificar->apagar(TipoNotificacion::CobroPendiente, GenerarCuentaPorCobrarOT::REFERENCIA, $orden->id);
    }
}
