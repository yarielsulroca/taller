<?php

namespace App\Actions\Periodos;

use App\Actions\Auditoria\RegistrarAuditoria;
use App\Domain\Auditoria\AccionAuditoria;
use App\Domain\Economia\EstadoMovimiento;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Models\Movimiento;
use App\Models\PeriodoCerrado;
use App\Models\Taller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class CerrarPeriodo
{
    public function __construct(private RegistrarAuditoria $auditoria) {}

    /**
     * @param  array{taller_id: int, desde: string, hasta: string, motivo?: string|null}  $datos
     * @return array{periodo: PeriodoCerrado, pendientes: int}
     */
    public function handle(array $datos, User $usuario): array
    {
        return DB::transaction(function () use ($datos, $usuario): array {
            $taller = Taller::query()->activos()->findOrFail((int) $datos['taller_id']);
            $desde = CarbonImmutable::parse((string) $datos['desde'])->startOfDay();
            $hasta = CarbonImmutable::parse((string) $datos['hasta'])->startOfDay();

            if ($hasta->lt($desde)) {
                throw ExcepcionDeDominio::de(
                    CodigoError::SolicitudInvalida,
                    'La fecha hasta no puede ser anterior a desde.',
                );
            }

            $solapa = PeriodoCerrado::query()
                ->vigentes()
                ->where('taller_id', $taller->id)
                ->whereDate('desde', '<=', $hasta->toDateString())
                ->whereDate('hasta', '>=', $desde->toDateString())
                ->exists();

            if ($solapa) {
                throw ExcepcionDeDominio::de(
                    CodigoError::EstadoInvalido,
                    'Ese rango se solapa con un período ya cerrado de este taller.',
                );
            }

            $pendientes = Movimiento::query()
                ->where('taller_id', $taller->id)
                ->where('estado', EstadoMovimiento::Pendiente->value)
                ->whereDate('fecha', '>=', $desde->toDateString())
                ->whereDate('fecha', '<=', $hasta->toDateString())
                ->count();

            $periodo = PeriodoCerrado::query()->create([
                'taller_id' => $taller->id,
                'desde' => $desde->toDateString(),
                'hasta' => $hasta->toDateString(),
                'cerrado_por' => $usuario->id,
                'cerrado_en' => now(),
                'motivo' => isset($datos['motivo']) ? trim((string) $datos['motivo']) : null,
            ]);

            $this->auditoria->handle(
                AccionAuditoria::CerrarPeriodo,
                'periodo_cerrado',
                $periodo->id,
                null,
                [
                    'taller_id' => $taller->id,
                    'desde' => $desde->toDateString(),
                    'hasta' => $hasta->toDateString(),
                    'pendientes' => $pendientes,
                ],
                $periodo->motivo,
                $usuario,
            );

            return ['periodo' => $periodo, 'pendientes' => $pendientes];
        });
    }
}
