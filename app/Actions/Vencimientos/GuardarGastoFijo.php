<?php

namespace App\Actions\Vencimientos;

use App\Domain\Dinero;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Vencimientos\PeriodicidadGasto;
use App\Models\GastoFijo;
use App\Models\Taller;
use App\Support\ValorOpcional;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class GuardarGastoFijo
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos, ?GastoFijo $gasto = null): GastoFijo
    {
        return DB::transaction(function () use ($datos, $gasto): GastoFijo {
            $taller = Taller::query()->activos()->findOrFail((int) $datos['taller_id']);

            if ($gasto instanceof GastoFijo && $gasto->taller_id !== $taller->id) {
                throw ExcepcionDeDominio::de(
                    CodigoError::TallerDistinto,
                    'Un gasto fijo no se muda de taller.',
                );
            }

            $monto = Dinero::de((string) $datos['monto_estimado']);

            if ($monto->esCero() || $monto->esNegativo()) {
                throw ExcepcionDeDominio::de(
                    CodigoError::SolicitudInvalida,
                    'El monto estimado tiene que ser mayor a cero.',
                );
            }

            $periodicidad = PeriodicidadGasto::from((string) $datos['periodicidad']);
            $dia = (int) $datos['dia_vencimiento'];
            $maximo = $periodicidad === PeriodicidadGasto::Semanal ? 7 : 31;

            if ($dia < 1 || $dia > $maximo) {
                throw ExcepcionDeDominio::de(
                    CodigoError::SolicitudInvalida,
                    $periodicidad === PeriodicidadGasto::Semanal
                        ? 'Para un gasto semanal el día va de 1 (lunes) a 7 (domingo).'
                        : 'El día de vencimiento va de 1 a 31.',
                );
            }

            $inicio = CarbonImmutable::parse((string) $datos['inicio'])->startOfDay();
            $fin = isset($datos['fin']) && $datos['fin'] !== ''
                ? CarbonImmutable::parse((string) $datos['fin'])->startOfDay()
                : null;

            if ($fin !== null && $fin->lt($inicio)) {
                throw ExcepcionDeDominio::de(
                    CodigoError::SolicitudInvalida,
                    'La fecha de fin no puede ser anterior al inicio.',
                );
            }

            $gasto ??= new GastoFijo;
            $gasto->fill([
                'taller_id' => $taller->id,
                'concepto' => trim((string) $datos['concepto']),
                'monto_estimado_centavos' => $monto->centavos(),
                'periodicidad' => $periodicidad,
                'dia_vencimiento' => $dia,
                'inicio' => $inicio->toDateString(),
                'fin' => $fin?->toDateString(),
                'dias_aviso' => max(0, min(60, (int) ($datos['dias_aviso'] ?? 5))),
                'rubro_id' => ValorOpcional::entero($datos['rubro_id'] ?? null),
            ]);

            if ($gasto->exists) {
                $gasto->version = $gasto->version + 1;
            }

            $gasto->save();

            return $gasto;
        });
    }
}
