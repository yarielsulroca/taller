<?php

namespace App\Actions\Vencimientos;

use App\Domain\Economia\EstadoMovimiento;
use App\Domain\Economia\NaturalezaMovimiento;
use App\Domain\Economia\SignoMovimiento;
use App\Domain\Personal\PeriodicidadPago;
use App\Domain\Vencimientos\CalendarioVencimientos;
use App\Domain\Vencimientos\EstadoVencimiento;
use App\Domain\Vencimientos\OrigenVencimiento;
use App\Models\GastoFijo;
use App\Models\Movimiento;
use App\Models\ParticipacionOT;
use App\Models\Taller;
use App\Models\Trabajador;
use App\Models\Vencimiento;
use App\Support\ValorOpcional;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Genera los vencimientos pendientes de gastos fijos (RN-121) y sueldos (RN-122).
 * Idempotente: cada vencimiento tiene una clave única (origen, referencia, fecha).
 */
final class GenerarVencimientos
{
    public function handle(?CarbonInterface $hoy = null): int
    {
        $hoy = CarbonImmutable::instance($hoy ?? now())->startOfDay();

        return DB::transaction(function () use ($hoy): int {
            return $this->gastosFijos($hoy) + $this->sueldos($hoy);
        });
    }

    private function gastosFijos(CarbonImmutable $hoy): int
    {
        $creados = 0;
        $desde = $hoy->subDays(CalendarioVencimientos::DIAS_ATRAS);

        $gastos = GastoFijo::query()
            ->activos()
            ->whereHas('taller', fn ($consulta) => $consulta->whereNull('archived_at'))
            ->get();

        foreach ($gastos as $gasto) {
            $fechas = CalendarioVencimientos::fechasGasto(
                $gasto->periodicidad,
                $gasto->dia_vencimiento,
                $gasto->inicio,
                $gasto->fin,
                $desde,
                $hoy->addDays($gasto->dias_aviso),
            );

            foreach ($fechas as $fecha) {
                $clave = sprintf('gasto_fijo:%d:%s', $gasto->id, $fecha->toDateString());

                if (Vencimiento::query()->where('clave', $clave)->exists()) {
                    continue;
                }

                Vencimiento::query()->create([
                    'taller_id' => $gasto->taller_id,
                    'origen' => OrigenVencimiento::GastoFijo,
                    'gasto_fijo_id' => $gasto->id,
                    'concepto' => $gasto->concepto,
                    'monto_centavos' => $gasto->monto_estimado_centavos,
                    'fecha_vencimiento' => $fecha->toDateString(),
                    'estado' => EstadoVencimiento::Pendiente,
                    'clave' => $clave,
                ]);
                $creados++;
            }
        }

        return $creados;
    }

    private function sueldos(CarbonImmutable $hoy): int
    {
        $creados = 0;
        $desde = $hoy->subDays(CalendarioVencimientos::DIAS_ATRAS);
        $tallerPorDefecto = Taller::query()->activos()->orderBy('id')->value('id');

        if (! is_int($tallerPorDefecto)) {
            return 0;
        }

        $trabajadores = Trabajador::query()
            ->activos()
            ->where('periodicidad_pago', '!=', PeriodicidadPago::PorJornal->value)
            ->get();

        foreach ($trabajadores as $trabajador) {
            $cierres = CalendarioVencimientos::cierresSueldo($trabajador->periodicidad_pago, $desde, $hoy);

            foreach ($cierres as $cierre) {
                $clave = sprintf('sueldo:%d:%s', $trabajador->id, $cierre->toDateString());

                if (Vencimiento::query()->where('clave', $clave)->exists()) {
                    continue;
                }

                $periodo = CalendarioVencimientos::periodoSueldo($trabajador->periodicidad_pago, $cierre);
                $liquidacion = $this->liquidacionDelPeriodo($trabajador, $periodo['desde'], $hoy);
                $tallerId = $this->tallerDondeTrabajo($trabajador, $periodo['desde'], $periodo['hasta'])
                    ?? ($liquidacion instanceof Movimiento ? $liquidacion->taller_id : $tallerPorDefecto);

                Vencimiento::query()->create([
                    'taller_id' => $tallerId,
                    'origen' => OrigenVencimiento::Sueldo,
                    'trabajador_id' => $trabajador->id,
                    'concepto' => 'Sueldo '.$trabajador->nombre,
                    'monto_centavos' => $trabajador->monto_periodo_centavos ?? 0,
                    'fecha_vencimiento' => $cierre->toDateString(),
                    'periodo_desde' => $periodo['desde']->toDateString(),
                    'periodo_hasta' => $periodo['hasta']->toDateString(),
                    'estado' => $liquidacion instanceof Movimiento ? EstadoVencimiento::Pagado : EstadoVencimiento::Pendiente,
                    'movimiento_id' => $liquidacion?->id,
                    'resuelto_en' => $liquidacion instanceof Movimiento ? now() : null,
                    'clave' => $clave,
                ]);
                $creados++;
            }
        }

        return $creados;
    }

    /**
     * Liquidación (no adelanto) del trabajador entre el inicio del período y hoy, todavía sin vencimiento asociado.
     */
    private function liquidacionDelPeriodo(Trabajador $trabajador, CarbonImmutable $desde, CarbonImmutable $hasta): ?Movimiento
    {
        return Movimiento::query()
            ->where('trabajador_id', $trabajador->id)
            ->where('signo', SignoMovimiento::Egreso->value)
            ->where('naturaleza', NaturalezaMovimiento::PagoTrabajador->value)
            ->where('es_adelanto', false)
            ->where('estado', '!=', EstadoMovimiento::Anulado->value)
            ->whereDate('fecha', '>=', $desde)
            ->whereDate('fecha', '<=', $hasta)
            ->whereNotExists(function ($consulta): void {
                $consulta->selectRaw('1')
                    ->from('vencimientos')
                    ->whereColumn('vencimientos.movimiento_id', 'movimientos.id');
            })
            ->orderBy('fecha')
            ->first();
    }

    /**
     * Taller donde más participó en el período; null si no participó en ninguna OT.
     */
    private function tallerDondeTrabajo(Trabajador $trabajador, CarbonImmutable $desde, CarbonImmutable $hasta): ?int
    {
        $fila = ParticipacionOT::query()
            ->join('ordenes', 'ordenes.id', '=', 'ot_participaciones.orden_id')
            ->where('ot_participaciones.trabajador_id', $trabajador->id)
            ->whereBetween('ot_participaciones.created_at', [$desde->startOfDay(), $hasta->endOfDay()])
            ->selectRaw('ordenes.taller_id, count(*) as veces')
            ->groupBy('ordenes.taller_id')
            ->orderByDesc('veces')
            ->first();

        return $fila === null ? null : ValorOpcional::entero($fila->getAttribute('taller_id'));
    }
}
