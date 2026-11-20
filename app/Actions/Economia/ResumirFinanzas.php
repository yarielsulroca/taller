<?php

namespace App\Actions\Economia;

use App\Domain\Dinero;
use App\Domain\Economia\EstadoComprobante;
use App\Domain\Economia\EstadoMovimiento;
use App\Domain\Economia\EstadoPago;
use App\Domain\Economia\MedioPago;
use App\Domain\Economia\OrigenComprobante;
use App\Domain\Economia\SignoMovimiento;
use App\Domain\Ordenes\EstadoOT;
use App\Domain\Vencimientos\EstadoVencimiento;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Comprobante;
use App\Models\Movimiento;
use App\Models\OrdenTrabajo;
use App\Models\Proveedor;
use App\Models\Taller;
use App\Models\Vencimiento;
use App\Support\ValorOpcional;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class ResumirFinanzas
{
    /**
     * @return array<string, mixed>
     */
    public function kpis(?int $tallerId, CarbonInterface $desde, CarbonInterface $hasta, bool $verImportes): array
    {
        $ingresos = $this->sumaMovimientos($tallerId, $desde, $hasta, SignoMovimiento::Ingreso);
        $egresos = $this->sumaMovimientos($tallerId, $desde, $hasta, SignoMovimiento::Egreso);
        $cxc = $this->totalCuentasPorCobrar($tallerId);
        $cxp = $this->totalCuentasPorPagar($tallerId);
        $otAbiertas = OrdenTrabajo::query()
            ->whereNotIn('estado', [EstadoOT::Cerrada->value, EstadoOT::Cancelada->value])
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->count();
        $pendientes = Movimiento::query()
            ->where('estado', EstadoMovimiento::Pendiente->value)
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->count();

        $totales = [
            'ingresos' => $verImportes ? $ingresos->formato() : null,
            'egresos' => $verImportes ? $egresos->formato() : null,
            'resultado' => $verImportes ? $ingresos->restar($egresos)->formato() : null,
            'cuentas_por_cobrar' => $verImportes ? $cxc->formato() : null,
            'cuentas_por_pagar' => $verImportes ? $cxp->formato() : null,
            'ot_abiertas' => $otAbiertas,
            'movimientos_pendientes' => $pendientes,
            'vencimientos_pendientes' => $this->vencimientosPendientes($tallerId),
        ];

        $desglose = [];

        if ($tallerId === null) {
            $desglose = $this->desglosePorTaller($desde, $hasta, $verImportes);
        }

        return [
            'totales' => $totales,
            'desglose' => $desglose,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function pendientes(?int $tallerId, bool $verImportes): array
    {
        return [
            'me_deben' => $verImportes ? $this->totalCuentasPorCobrar($tallerId)->formato() : null,
            'debo' => $verImportes ? $this->totalCuentasPorPagar($tallerId)->formato() : null,
            'sin_comprobar' => Movimiento::query()
                ->where('estado', EstadoMovimiento::Pendiente->value)
                ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
                ->count(),
            'vencimientos_pendientes' => $this->vencimientosPendientes($tallerId),
            'vencimientos_monto' => $verImportes ? $this->montoVencimientosPendientes($tallerId)->formato() : null,
        ];
    }

    private function vencimientosPendientes(?int $tallerId): int
    {
        return Vencimiento::query()
            ->where('estado', EstadoVencimiento::Pendiente->value)
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->count();
    }

    private function montoVencimientosPendientes(?int $tallerId): Dinero
    {
        $total = (int) Vencimiento::query()
            ->where('estado', EstadoVencimiento::Pendiente->value)
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->sum('monto_centavos');

        return Dinero::deCentavos($total);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function medios(?int $tallerId, CarbonInterface $desde, CarbonInterface $hasta, bool $verImportes): array
    {
        $filas = Movimiento::query()
            ->selectRaw('medio, signo, sum(monto_centavos) as total')
            ->where('estado', EstadoMovimiento::Comprobado->value)
            ->whereDate('fecha', '>=', $desde)
            ->whereDate('fecha', '<=', $hasta)
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->groupBy('medio', 'signo')
            ->get();

        $porMedio = [];

        foreach (MedioPago::cases() as $medio) {
            $porMedio[$medio->value] = [
                'medio' => $medio->value,
                'medio_etiqueta' => $medio->etiqueta(),
                'ingresos' => 0,
                'egresos' => 0,
            ];
        }

        foreach ($filas as $fila) {
            $clave = $this->valorEnumerado($fila->medio);
            $porMedio[$clave] ??= [
                'medio' => $clave,
                'medio_etiqueta' => $clave,
                'ingresos' => 0,
                'egresos' => 0,
            ];

            $total = ValorOpcional::entero($fila->getAttribute('total')) ?? 0;

            if ($this->valorEnumerado($fila->signo) === SignoMovimiento::Ingreso->value) {
                $porMedio[$clave]['ingresos'] += $total;
            } else {
                $porMedio[$clave]['egresos'] += $total;
            }
        }

        $listado = [];

        foreach ($porMedio as $fila) {
            $ingresos = Dinero::deCentavos($fila['ingresos']);
            $egresos = Dinero::deCentavos($fila['egresos']);
            $listado[] = [
                'medio' => $fila['medio'],
                'medio_etiqueta' => $fila['medio_etiqueta'],
                'ingresos' => $verImportes ? $ingresos->formato() : null,
                'egresos' => $verImportes ? $egresos->formato() : null,
                'saldo' => $verImportes ? $ingresos->restar($egresos)->formato() : null,
            ];
        }

        return $listado;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function cuentasPorCobrar(?int $tallerId, string $q): array
    {
        $ordenes = OrdenTrabajo::query()
            ->with(['cliente', 'taller'])
            ->whereNotIn('estado', [EstadoOT::Cerrada->value, EstadoOT::Cancelada->value])
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->orderBy('id')
            ->get();

        $cobrados = $this->cobradoPorOrden($ordenes->modelKeys());
        $cuentas = [];

        foreach ($ordenes as $orden) {
            $saldo = $orden->total_centavos - (int) ($cobrados[$orden->id] ?? 0);

            if ($saldo <= 0) {
                continue;
            }

            $cliente = $orden->getRelation('cliente');
            $taller = $orden->getRelation('taller');

            if (! $cliente instanceof Cliente || ! $taller instanceof Taller) {
                continue;
            }

            $clave = $orden->taller_id.'-'.$orden->cliente_id;
            $cuentas[$clave] ??= [
                'id' => $orden->cliente_id,
                'nombre' => $cliente->nombre,
                'taller_nombre' => $taller->razon_social,
                'taller_id' => $orden->taller_id,
                'saldo_centavos' => 0,
                'ordenes' => 0,
            ];
            $cuentas[$clave]['saldo_centavos'] += $saldo;
            $cuentas[$clave]['ordenes']++;
        }

        return $this->formatearCuentas($cuentas);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function cuentasPorPagar(?int $tallerId, string $q): array
    {
        $compras = Compra::query()
            ->with(['proveedor', 'taller'])
            ->whereIn('estado_pago', [EstadoPago::Pendiente->value, EstadoPago::Parcial->value])
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->orderBy('id')
            ->get();

        $cuentas = [];

        foreach ($compras as $compra) {
            $saldo = $compra->total_centavos - $compra->pagado_centavos;

            if ($saldo <= 0) {
                continue;
            }

            $proveedor = $compra->getRelation('proveedor');
            $taller = $compra->getRelation('taller');

            if (! $proveedor instanceof Proveedor || ! $taller instanceof Taller) {
                continue;
            }

            $clave = $compra->taller_id.'-'.$compra->proveedor_id;
            $cuentas[$clave] ??= [
                'id' => $compra->proveedor_id,
                'nombre' => $proveedor->razon_social,
                'taller_nombre' => $taller->razon_social,
                'taller_id' => $compra->taller_id,
                'saldo_centavos' => 0,
                'ordenes' => 0,
            ];
            $cuentas[$clave]['saldo_centavos'] += $saldo;
            $cuentas[$clave]['ordenes']++;
        }

        return $this->formatearCuentas($cuentas);
    }

    /**
     * Compara el período actual con el anterior de igual duración (crecimiento / merma).
     *
     * @return array<string, mixed>|null
     */
    public function comparacion(?int $tallerId, CarbonInterface $desde, CarbonInterface $hasta, bool $verImportes): ?array
    {
        if (! $verImportes) {
            return null;
        }

        $dias = max(1, $desde->copy()->startOfDay()->diffInDays($hasta->copy()->startOfDay()) + 1);
        $hastaAnterior = $desde->copy()->subDay()->endOfDay();
        $desdeAnterior = $hastaAnterior->copy()->subDays($dias - 1)->startOfDay();

        $ingresos = $this->sumaMovimientos($tallerId, $desde, $hasta, SignoMovimiento::Ingreso);
        $egresos = $this->sumaMovimientos($tallerId, $desde, $hasta, SignoMovimiento::Egreso);
        $resultado = $ingresos->restar($egresos);

        $ingresosAnt = $this->sumaMovimientos($tallerId, $desdeAnterior, $hastaAnterior, SignoMovimiento::Ingreso);
        $egresosAnt = $this->sumaMovimientos($tallerId, $desdeAnterior, $hastaAnterior, SignoMovimiento::Egreso);
        $resultadoAnt = $ingresosAnt->restar($egresosAnt);

        return [
            'desde_anterior' => $desdeAnterior->toDateString(),
            'hasta_anterior' => $hastaAnterior->toDateString(),
            'ingresos' => $this->variacion($ingresos, $ingresosAnt),
            'egresos' => $this->variacion($egresos, $egresosAnt),
            'resultado' => $this->variacion($resultado, $resultadoAnt),
        ];
    }

    /**
     * Serie mensual de caja comprobada (últimos N meses hasta $hasta).
     *
     * @return list<array<string, mixed>>|null
     */
    public function serieMensual(?int $tallerId, CarbonInterface $hasta, bool $verImportes, int $meses = 6): ?array
    {
        if (! $verImportes) {
            return null;
        }

        $meses = max(3, min(12, $meses));
        $etiquetas = [
            1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr', 5 => 'may', 6 => 'jun',
            7 => 'jul', 8 => 'ago', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic',
        ];
        $serie = [];
        $base = $hasta->copy()->startOfMonth();

        for ($i = $meses - 1; $i >= 0; $i--) {
            $inicio = $base->copy()->subMonths($i)->startOfMonth();
            $fin = $inicio->copy()->endOfMonth();
            $ingresos = $this->sumaMovimientos($tallerId, $inicio, $fin, SignoMovimiento::Ingreso);
            $egresos = $this->sumaMovimientos($tallerId, $inicio, $fin, SignoMovimiento::Egreso);
            $serie[] = [
                'mes' => $inicio->format('Y-m'),
                'etiqueta' => ($etiquetas[(int) $inicio->month] ?? $inicio->format('m')).' '.$inicio->format('y'),
                'ingresos' => $ingresos->formato(),
                'egresos' => $egresos->formato(),
                'resultado' => $ingresos->restar($egresos)->formato(),
                'ingresos_centavos' => $ingresos->centavos(),
                'egresos_centavos' => $egresos->centavos(),
                'resultado_centavos' => $ingresos->restar($egresos)->centavos(),
            ];
        }

        return $serie;
    }

    /**
     * Semáforos del panel (operativos siempre; montos sólo con importes).
     *
     * @return list<array{clave: string, tono: string, titulo: string, detalle: string}>
     */
    public function alertas(
        ?int $tallerId,
        CarbonInterface $desde,
        CarbonInterface $hasta,
        bool $verImportes,
    ): array {
        $alertas = [];
        $pendientesMov = Movimiento::query()
            ->where('estado', EstadoMovimiento::Pendiente->value)
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->count();
        $vencimientos = $this->vencimientosPendientes($tallerId);
        $otAbiertas = OrdenTrabajo::query()
            ->whereNotIn('estado', [EstadoOT::Cerrada->value, EstadoOT::Cancelada->value])
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->count();

        if ($verImportes) {
            $ingresos = $this->sumaMovimientos($tallerId, $desde, $hasta, SignoMovimiento::Ingreso);
            $egresos = $this->sumaMovimientos($tallerId, $desde, $hasta, SignoMovimiento::Egreso);
            $resultado = $ingresos->restar($egresos);
            $alertas[] = [
                'clave' => 'resultado',
                'tono' => $resultado->esNegativo() ? 'peligro' : ($resultado->esCero() ? 'aviso' : 'ok'),
                'titulo' => $resultado->esNegativo() ? 'Resultado en rojo' : 'Resultado en verde',
                'detalle' => $resultado->esNegativo()
                    ? 'Los egresos superan a los ingresos en el período.'
                    : 'La caja del período está en positivo o equilibrada.',
            ];

            $iva = $this->sumaIva($tallerId, $desde, $hasta, OrigenComprobante::Taller)
                ->restar($this->sumaIva($tallerId, $desde, $hasta, OrigenComprobante::Proveedor));
            $alertas[] = [
                'clave' => 'iva',
                'tono' => $iva->esNegativo() ? 'ok' : ($iva->esCero() ? 'aviso' : 'peligro'),
                'titulo' => $iva->esNegativo() ? 'IVA a favor' : ($iva->esCero() ? 'IVA neutro' : 'IVA a pagar'),
                'detalle' => 'Posición fiscal del período (débito − crédito).',
            ];
        }

        $alertas[] = [
            'clave' => 'sin_comprobar',
            'tono' => $pendientesMov > 0 ? 'aviso' : 'ok',
            'titulo' => $pendientesMov > 0 ? 'Hay movimientos sin comprobar' : 'Caja al día',
            'detalle' => $pendientesMov > 0
                ? $pendientesMov.' pendiente'.($pendientesMov === 1 ? '' : 's').' de comprobar.'
                : 'No hay movimientos pendientes de comprobar.',
        ];
        $alertas[] = [
            'clave' => 'vencimientos',
            'tono' => $vencimientos > 0 ? 'peligro' : 'ok',
            'titulo' => $vencimientos > 0 ? 'Vencimientos pendientes' : 'Sin vencimientos abiertos',
            'detalle' => $vencimientos > 0
                ? $vencimientos.' obligación'.($vencimientos === 1 ? '' : 'es').' por resolver.'
                : 'No hay gastos fijos ni sueldos pendientes.',
        ];
        $alertas[] = [
            'clave' => 'ot',
            'tono' => $otAbiertas > 5 ? 'aviso' : 'info',
            'titulo' => 'OT abiertas',
            'detalle' => $otAbiertas.' orden'.($otAbiertas === 1 ? '' : 'es').' en curso.',
        ];

        return $alertas;
    }

    /**
     * @return array{actual: string, anterior: string, delta: string, delta_pct: float|null, sentido: string}
     */
    private function variacion(Dinero $actual, Dinero $anterior): array
    {
        $delta = $actual->restar($anterior);
        $pct = null;

        if (! $anterior->esCero()) {
            $pct = round(($delta->centavos() / abs($anterior->centavos())) * 100, 1);
        } elseif (! $actual->esCero()) {
            $pct = null;
        } else {
            $pct = 0.0;
        }

        $sentido = 'igual';

        if ($delta->centavos() > 0) {
            $sentido = 'sube';
        } elseif ($delta->centavos() < 0) {
            $sentido = 'baja';
        }

        return [
            'actual' => $actual->formato(),
            'anterior' => $anterior->formato(),
            'delta' => $delta->formato(),
            'delta_pct' => $pct,
            'sentido' => $sentido,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function iva(?int $tallerId, CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $debito = $this->sumaIva($tallerId, $desde, $hasta, OrigenComprobante::Taller);
        $credito = $this->sumaIva($tallerId, $desde, $hasta, OrigenComprobante::Proveedor);
        $desglose = [];

        if ($tallerId === null) {
            foreach (Taller::query()->activos()->orderBy('razon_social')->get() as $taller) {
                $debitoTaller = $this->sumaIva($taller->id, $desde, $hasta, OrigenComprobante::Taller);
                $creditoTaller = $this->sumaIva($taller->id, $desde, $hasta, OrigenComprobante::Proveedor);
                $desglose[] = [
                    'taller_id' => $taller->id,
                    'taller_nombre' => $taller->razon_social,
                    'debito' => $debitoTaller->formato(),
                    'credito' => $creditoTaller->formato(),
                    'resultado' => $debitoTaller->restar($creditoTaller)->formato(),
                ];
            }
        }

        return [
            'debito' => $debito->formato(),
            'credito' => $credito->formato(),
            'resultado' => $debito->restar($credito)->formato(),
            'desglose' => $desglose,
        ];
    }

    /**
     * @return Collection<int, Movimiento>
     */
    public function movimientosExportables(?int $tallerId, CarbonInterface $desde, CarbonInterface $hasta): Collection
    {
        return Movimiento::query()
            ->with(['taller', 'cliente', 'proveedor', 'trabajador', 'orden'])
            ->where('estado', EstadoMovimiento::Comprobado->value)
            ->whereDate('fecha', '>=', $desde)
            ->whereDate('fecha', '<=', $hasta)
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();
    }

    private function sumaMovimientos(?int $tallerId, CarbonInterface $desde, CarbonInterface $hasta, SignoMovimiento $signo): Dinero
    {
        $total = (int) Movimiento::query()
            ->where('estado', EstadoMovimiento::Comprobado->value)
            ->where('signo', $signo->value)
            ->whereDate('fecha', '>=', $desde)
            ->whereDate('fecha', '<=', $hasta)
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->sum('monto_centavos');

        return Dinero::deCentavos($total);
    }

    private function sumaIva(?int $tallerId, CarbonInterface $desde, CarbonInterface $hasta, OrigenComprobante $origen): Dinero
    {
        $total = (int) Comprobante::query()
            ->where('origen', $origen->value)
            ->where('es_fiscal', true)
            ->where('estado', '!=', EstadoComprobante::Anulado->value)
            ->whereDate('fecha', '>=', $desde)
            ->whereDate('fecha', '<=', $hasta)
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->sum('iva_centavos');

        return Dinero::deCentavos($total);
    }

    private function totalCuentasPorCobrar(?int $tallerId): Dinero
    {
        $ordenes = OrdenTrabajo::query()
            ->whereNotIn('estado', [EstadoOT::Cerrada->value, EstadoOT::Cancelada->value])
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->get(['id', 'total_centavos']);

        $cobrados = $this->cobradoPorOrden($ordenes->modelKeys());
        $saldo = 0;

        foreach ($ordenes as $orden) {
            $saldo += max(0, $orden->total_centavos - (int) ($cobrados[$orden->id] ?? 0));
        }

        return Dinero::deCentavos($saldo);
    }

    private function totalCuentasPorPagar(?int $tallerId): Dinero
    {
        $total = (int) Compra::query()
            ->whereIn('estado_pago', [EstadoPago::Pendiente->value, EstadoPago::Parcial->value])
            ->when($tallerId !== null, fn ($consulta) => $consulta->where('taller_id', $tallerId))
            ->selectRaw('coalesce(sum(total_centavos - pagado_centavos), 0) as saldo')
            ->value('saldo');

        return Dinero::deCentavos($total);
    }

    /**
     * @param  list<int>|array<int, int>  $ordenIds
     * @return array<int, int>
     */
    private function cobradoPorOrden(array $ordenIds): array
    {
        if ($ordenIds === []) {
            return [];
        }

        /** @var array<int, int> $cobrados */
        $cobrados = [];

        $filas = Movimiento::query()
            ->selectRaw('orden_id, sum(monto_centavos + retenciones_centavos) as total')
            ->whereIn('orden_id', $ordenIds)
            ->where('signo', SignoMovimiento::Ingreso->value)
            ->where('estado', EstadoMovimiento::Comprobado->value)
            ->groupBy('orden_id')
            ->get();

        foreach ($filas as $fila) {
            $ordenId = ValorOpcional::entero($fila->getAttribute('orden_id'));
            $total = ValorOpcional::entero($fila->getAttribute('total'));

            if ($ordenId === null || $total === null) {
                continue;
            }

            $cobrados[$ordenId] = $total;
        }

        return $cobrados;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function desglosePorTaller(CarbonInterface $desde, CarbonInterface $hasta, bool $verImportes): array
    {
        $desglose = [];

        foreach (Taller::query()->activos()->orderBy('razon_social')->get() as $taller) {
            $ingresos = $this->sumaMovimientos($taller->id, $desde, $hasta, SignoMovimiento::Ingreso);
            $egresos = $this->sumaMovimientos($taller->id, $desde, $hasta, SignoMovimiento::Egreso);
            $desglose[] = [
                'taller_id' => $taller->id,
                'taller_nombre' => $taller->razon_social,
                'ingresos' => $verImportes ? $ingresos->formato() : null,
                'egresos' => $verImportes ? $egresos->formato() : null,
                'resultado' => $verImportes ? $ingresos->restar($egresos)->formato() : null,
                'cuentas_por_cobrar' => $verImportes ? $this->totalCuentasPorCobrar($taller->id)->formato() : null,
                'cuentas_por_pagar' => $verImportes ? $this->totalCuentasPorPagar($taller->id)->formato() : null,
            ];
        }

        return $desglose;
    }

    /**
     * @param  array<string, array{id: int, nombre: string, taller_nombre: string, taller_id: int, saldo_centavos: int, ordenes: int}>  $cuentas
     * @return list<array<string, mixed>>
     */
    private function formatearCuentas(array $cuentas): array
    {
        $listado = array_values($cuentas);

        usort($listado, fn (array $a, array $b): int => $b['saldo_centavos'] <=> $a['saldo_centavos']);

        return array_map(fn (array $cuenta): array => [
            'id' => $cuenta['id'],
            'nombre' => $cuenta['nombre'],
            'taller_nombre' => $cuenta['taller_nombre'],
            'saldo' => Dinero::deCentavos($cuenta['saldo_centavos'])->formato(),
            'documentos' => $cuenta['ordenes'],
        ], $listado);
    }

    private function valorEnumerado(mixed $valor): string
    {
        if ($valor instanceof BackedEnum) {
            return (string) $valor->value;
        }

        if (is_string($valor) || is_int($valor)) {
            return (string) $valor;
        }

        return '';
    }
}
