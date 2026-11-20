<?php

namespace App\Support;

use App\Domain\Dinero;
use App\Domain\Vencimientos\SeveridadVencimiento;
use App\Models\GastoFijo;
use App\Models\Vencimiento;

final class VencimientoVista
{
    /**
     * @return array<string, mixed>
     */
    public static function vencimiento(Vencimiento $vencimiento): array
    {
        $vencimiento->loadMissing(['taller', 'trabajador', 'gastoFijo', 'movimiento']);

        return [
            'id' => $vencimiento->id,
            'taller_id' => $vencimiento->taller_id,
            'taller_nombre' => $vencimiento->taller->razon_social,
            'origen' => $vencimiento->origen->value,
            'origen_etiqueta' => $vencimiento->origen->etiqueta(),
            'concepto' => $vencimiento->concepto,
            'trabajador' => $vencimiento->trabajador?->nombre,
            'monto' => Dinero::deCentavos($vencimiento->monto_centavos)->formato(),
            'fecha_vencimiento' => $vencimiento->fecha_vencimiento->toDateString(),
            'periodo_desde' => $vencimiento->periodo_desde?->toDateString(),
            'periodo_hasta' => $vencimiento->periodo_hasta?->toDateString(),
            'estado' => $vencimiento->estado->value,
            'estado_etiqueta' => $vencimiento->estado->etiqueta(),
            'severidad' => $vencimiento->estado->estaResuelto()
                ? null
                : SeveridadVencimiento::para($vencimiento->fecha_vencimiento, now()),
            'motivo_omision' => $vencimiento->motivo_omision,
            'movimiento_id' => $vencimiento->movimiento_id,
            'pagado' => $vencimiento->movimiento === null
                ? null
                : Dinero::deCentavos($vencimiento->movimiento->monto_centavos)->formato(),
            'resuelto_en' => $vencimiento->resuelto_en?->toDateTimeString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function gastoFijo(GastoFijo $gasto): array
    {
        $gasto->loadMissing(['taller', 'rubro']);

        return [
            'id' => $gasto->id,
            'taller_id' => $gasto->taller_id,
            'taller_nombre' => $gasto->taller->razon_social,
            'concepto' => $gasto->concepto,
            'monto_estimado' => Dinero::deCentavos($gasto->monto_estimado_centavos)->formato(),
            'periodicidad' => $gasto->periodicidad->value,
            'periodicidad_etiqueta' => $gasto->periodicidad->etiqueta(),
            'dia_vencimiento' => $gasto->dia_vencimiento,
            'inicio' => $gasto->inicio->toDateString(),
            'fin' => $gasto->fin?->toDateString(),
            'dias_aviso' => $gasto->dias_aviso,
            'rubro_id' => $gasto->rubro_id,
            'rubro_nombre' => $gasto->rubro?->nombre,
            'archivado' => $gasto->estaArchivado(),
        ];
    }
}
