<?php

namespace App\Actions\Periodos;

use App\Actions\Auditoria\RegistrarAuditoria;
use App\Domain\Auditoria\AccionAuditoria;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Models\PeriodoCerrado;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ReabrirPeriodo
{
    public function __construct(private RegistrarAuditoria $auditoria) {}

    public function handle(PeriodoCerrado $periodo, User $usuario, ?string $motivo = null): PeriodoCerrado
    {
        return DB::transaction(function () use ($periodo, $usuario, $motivo): PeriodoCerrado {
            $periodo = PeriodoCerrado::query()->lockForUpdate()->findOrFail($periodo->id);

            if (! $periodo->estaVigente()) {
                throw ExcepcionDeDominio::de(
                    CodigoError::EstadoInvalido,
                    'Ese período ya está reabierto.',
                );
            }

            $antes = [
                'taller_id' => $periodo->taller_id,
                'desde' => $periodo->desde->toDateString(),
                'hasta' => $periodo->hasta->toDateString(),
            ];

            $periodo->forceFill([
                'reabierto_por' => $usuario->id,
                'reabierto_en' => now(),
                'motivo' => $motivo !== null && trim($motivo) !== ''
                    ? trim($motivo)
                    : $periodo->motivo,
            ])->save();

            $this->auditoria->handle(
                AccionAuditoria::ReabrirPeriodo,
                'periodo_cerrado',
                $periodo->id,
                $antes,
                [
                    'reabierto_en' => $periodo->reabierto_en?->toDateTimeString(),
                ],
                $periodo->motivo,
                $usuario,
            );

            return $periodo;
        });
    }
}
