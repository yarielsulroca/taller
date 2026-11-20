<?php

namespace App\Actions\Ordenes;

use App\Actions\Notificaciones\Notificar;
use App\Domain\Notificaciones\TipoNotificacion;
use App\Models\OrdenTrabajo;
use App\Models\ParticipacionOT;
use App\Models\Trabajador;
use Illuminate\Support\Facades\DB;

final class GuardarParticipacionOT
{
    public function __construct(private Notificar $notificar) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(OrdenTrabajo $orden, array $datos): ParticipacionOT
    {
        return DB::transaction(function () use ($orden, $datos): ParticipacionOT {
            $trabajador = Trabajador::query()->activos()->findOrFail((int) $datos['trabajador_id']);

            $participacion = ParticipacionOT::query()->create([
                'orden_id' => $orden->id,
                'trabajador_id' => $trabajador->id,
                'desde' => $datos['desde'] ?? now(),
                'hasta' => $datos['hasta'] ?? null,
                'horas' => $datos['horas'] ?? null,
                'notas' => isset($datos['notas']) ? trim((string) $datos['notas']) : null,
            ]);

            $this->notificar->apagar(TipoNotificacion::OtSinAsignar, 'orden', $orden->id);

            return $participacion;
        });
    }
}
