<?php

namespace App\Actions\Economia;

use App\Actions\Auditoria\RegistrarAuditoria;
use App\Domain\Auditoria\AccionAuditoria;
use App\Domain\Economia\EstadoCuota;
use App\Domain\Economia\EstadoMovimiento;
use App\Domain\Economia\EstadoPago;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Periodos\AsegurarPeriodoAbierto;
use App\Models\Compra;
use App\Models\Cuota;
use App\Models\Movimiento;
use Illuminate\Support\Facades\DB;

final class AnularMovimiento
{
    public function __construct(private RegistrarAuditoria $auditoria) {}

    public function handle(Movimiento $movimiento, ?string $motivo = null): Movimiento
    {
        return DB::transaction(function () use ($movimiento, $motivo): Movimiento {
            $movimiento = Movimiento::query()->lockForUpdate()->findOrFail($movimiento->id);

            if ($movimiento->estado === EstadoMovimiento::Anulado) {
                throw ExcepcionDeDominio::de(
                    CodigoError::EstadoInvalido,
                    'Ese movimiento ya está anulado.',
                );
            }

            AsegurarPeriodoAbierto::para($movimiento->taller_id, $movimiento->fecha);

            $antes = [
                'estado' => $movimiento->estado->value,
                'monto_centavos' => $movimiento->monto_centavos,
                'taller_id' => $movimiento->taller_id,
                'fecha' => $movimiento->fecha->toDateString(),
            ];

            $movimiento->load(['imputaciones']);

            foreach ($movimiento->imputaciones as $imputacion) {
                if ($imputacion->cuota_id !== null) {
                    $cuota = Cuota::query()->lockForUpdate()->find($imputacion->cuota_id);

                    if ($cuota instanceof Cuota) {
                        $cuota->monto_pagado_centavos = max(0, $cuota->monto_pagado_centavos - $imputacion->monto_centavos);
                        $cuota->estado = $cuota->monto_pagado_centavos === 0
                            ? EstadoCuota::Pendiente
                            : EstadoCuota::Parcial;
                        $cuota->save();
                    }
                } elseif ($imputacion->orden_id !== null) {
                    $cuota = GenerarCuentaPorCobrarOT::cuotaDe($imputacion->orden_id, true);

                    if ($cuota instanceof Cuota) {
                        $cuota->monto_pagado_centavos = max(0, $cuota->monto_pagado_centavos - $imputacion->monto_centavos);
                        $cuota->estado = GenerarCuentaPorCobrarOT::estadoSegunSaldo($cuota->monto_centavos, $cuota->monto_pagado_centavos);
                        $cuota->save();
                    }
                }

                if ($imputacion->compra_id !== null) {
                    $compra = Compra::query()->lockForUpdate()->find($imputacion->compra_id);

                    if ($compra instanceof Compra) {
                        $compra->pagado_centavos = max(0, $compra->pagado_centavos - $imputacion->monto_centavos);
                        $compra->estado_pago = $compra->pagado_centavos === 0
                            ? EstadoPago::Pendiente
                            : ($compra->pagado_centavos >= $compra->total_centavos
                                ? EstadoPago::Pagada
                                : EstadoPago::Parcial);
                        $compra->save();
                    }
                }
            }

            Movimiento::query()
                ->where('descontado_en_id', $movimiento->id)
                ->update(['descontado_en_id' => null]);

            $movimiento->estado = EstadoMovimiento::Anulado;
            $movimiento->save();

            $this->auditoria->handle(
                AccionAuditoria::Anular,
                'movimiento',
                $movimiento->id,
                $antes,
                ['estado' => EstadoMovimiento::Anulado->value],
                $motivo,
            );

            return $movimiento;
        });
    }
}
