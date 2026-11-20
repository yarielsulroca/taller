<?php

namespace App\Actions\Economia;

use App\Actions\Auditoria\RegistrarAuditoria;
use App\Actions\Ordenes\MarcarOrdenCobrada;
use App\Domain\Auditoria\AccionAuditoria;
use App\Domain\Dinero;
use App\Domain\Economia\EstadoCuota;
use App\Domain\Economia\EstadoMovimiento;
use App\Domain\Economia\EstadoPago;
use App\Domain\Economia\MedioPago;
use App\Domain\Economia\NaturalezaMovimiento;
use App\Domain\Economia\PertenenciaTaller;
use App\Domain\Economia\Retencion;
use App\Domain\Economia\SaldoDocumento;
use App\Domain\Economia\SignoMovimiento;
use App\Domain\Economia\TipoPagoMovimiento;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Periodos\AsegurarPeriodoAbierto;
use App\Models\AdjuntoMovimiento;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Cuota;
use App\Models\Imputacion;
use App\Models\Movimiento;
use App\Models\OrdenTrabajo;
use App\Models\Proveedor;
use App\Models\RetencionMovimiento;
use App\Models\Taller;
use App\Models\Trabajador;
use App\Support\ValorOpcional;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RegistrarMovimiento
{
    public function __construct(
        private MarcarOrdenCobrada $marcarCobrada,
        private RegistrarAuditoria $auditoria,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos): Movimiento
    {
        return DB::transaction(function () use ($datos): Movimiento {
            $taller = Taller::query()->activos()->findOrFail((int) $datos['taller_id']);
            AsegurarPeriodoAbierto::para($taller->id, (string) $datos['fecha']);
            $signo = SignoMovimiento::from((string) $datos['signo']);
            $medio = MedioPago::from((string) $datos['medio']);
            $monto = Dinero::de((string) $datos['monto']);
            $tipoPago = isset($datos['tipo']) && $datos['tipo'] !== ''
                ? TipoPagoMovimiento::from((string) $datos['tipo'])
                : null;

            if ($monto->esCero() || $monto->esNegativo()) {
                throw ExcepcionDeDominio::de(
                    CodigoError::SolicitudInvalida,
                    'El importe tiene que ser mayor a cero.',
                );
            }

            $ordenId = ValorOpcional::entero($datos['orden_id'] ?? null);
            $orden = $ordenId === null ? null : OrdenTrabajo::query()->lockForUpdate()->findOrFail($ordenId);
            PertenenciaTaller::asegurar($orden, $taller->id);

            $compraId = ValorOpcional::entero($datos['compra_id'] ?? null);
            $compra = $compraId === null ? null : Compra::query()->lockForUpdate()->findOrFail($compraId);

            if ($compra instanceof Compra && $compra->taller_id !== $taller->id) {
                throw ExcepcionDeDominio::de(
                    CodigoError::TallerDistinto,
                    'Esa compra es de otro taller.',
                );
            }

            $clienteId = ValorOpcional::entero($datos['cliente_id'] ?? null);
            $cliente = $clienteId === null
                ? $orden?->cliente
                : Cliente::query()->activos()->findOrFail($clienteId);
            $proveedorId = ValorOpcional::entero($datos['proveedor_id'] ?? null);
            $proveedor = $proveedorId === null
                ? $compra?->proveedor
                : Proveedor::query()->activos()->findOrFail($proveedorId);
            $trabajadorId = ValorOpcional::entero($datos['trabajador_id'] ?? null);
            $trabajador = $trabajadorId === null
                ? null
                : Trabajador::query()->activos()->findOrFail($trabajadorId);

            $naturaleza = self::naturaleza($signo, $tipoPago, $datos['naturaleza'] ?? null);
            $esAdelanto = $tipoPago === TipoPagoMovimiento::Adelanto;
            $esLiquidacion = $tipoPago === TipoPagoMovimiento::Liquidacion;

            $retenciones = Retencion::desdeLista($datos['retenciones'] ?? null);
            $totalRetenciones = Retencion::total($retenciones);

            if ($retenciones !== [] && ! self::admiteRetenciones($signo, $tipoPago)) {
                throw ExcepcionDeDominio::de(
                    CodigoError::SolicitudInvalida,
                    'Las retenciones sólo van en cobros y en pagos a proveedores.',
                );
            }

            $imputado = $monto->sumar($totalRetenciones);

            if ($signo === SignoMovimiento::Ingreso && $orden instanceof OrdenTrabajo) {
                $saldo = self::saldoOrden($orden);
                SaldoDocumento::asegurarNoExcede($saldo, $imputado);
            }

            if ($signo === SignoMovimiento::Egreso && $compra instanceof Compra) {
                $saldo = Dinero::deCentavos(max(0, $compra->total_centavos - $compra->pagado_centavos));
                SaldoDocumento::asegurarNoExcede($saldo, $imputado);
            }

            if ($esAdelanto && ! $trabajador instanceof Trabajador) {
                throw ExcepcionDeDominio::de(
                    CodigoError::SolicitudInvalida,
                    'El adelanto necesita un trabajador.',
                );
            }

            $adelantos = [];
            $montoFinal = $monto;

            if ($esLiquidacion) {
                if (! $trabajador instanceof Trabajador) {
                    throw ExcepcionDeDominio::de(
                        CodigoError::SolicitudInvalida,
                        'La liquidación necesita un trabajador.',
                    );
                }

                /** @var list<Movimiento> $adelantos */
                $adelantos = Movimiento::query()
                    ->where('trabajador_id', $trabajador->id)
                    ->where('es_adelanto', true)
                    ->whereNull('descontado_en_id')
                    ->where('estado', '!=', EstadoMovimiento::Anulado->value)
                    ->lockForUpdate()
                    ->orderBy('fecha')
                    ->get()
                    ->all();

                $descontar = 0;

                foreach ($adelantos as $adelanto) {
                    $descontar += $adelanto->monto_centavos;
                }

                $neto = max(0, $monto->centavos() - $descontar);
                $montoFinal = Dinero::deCentavos($neto);
            }

            $estado = self::estadoInicial($medio, $datos['adjunto'] ?? null);

            $movimiento = new Movimiento;

            if ($cliente instanceof Cliente) {
                $movimiento->cliente()->associate($cliente);
            }

            if ($proveedor instanceof Proveedor) {
                $movimiento->proveedor()->associate($proveedor);
            }

            if ($trabajador instanceof Trabajador) {
                $movimiento->trabajador()->associate($trabajador);
            }

            $movimiento->fill([
                'taller_id' => $taller->id,
                'fecha' => $datos['fecha'],
                'signo' => $signo,
                'naturaleza' => $naturaleza,
                'monto_centavos' => $montoFinal->centavos(),
                'retenciones_centavos' => $totalRetenciones->centavos(),
                'medio' => $medio,
                'estado' => $estado,
                'cliente_id' => $cliente?->id,
                'proveedor_id' => $proveedor?->id,
                'trabajador_id' => $trabajador?->id,
                'orden_id' => $orden?->id,
                'compra_id' => $compra?->id,
                'rubro_id' => ValorOpcional::entero($datos['rubro_id'] ?? null),
                'tipo_pago_id' => ValorOpcional::entero($datos['tipo_pago_id'] ?? null),
                'es_adelanto' => $esAdelanto,
                'observaciones' => isset($datos['observaciones']) ? trim((string) $datos['observaciones']) : null,
            ]);
            $movimiento->save();

            $adjunto = $datos['adjunto'] ?? null;

            if ($adjunto instanceof UploadedFile) {
                self::guardarAdjunto($movimiento, $adjunto);
            }

            foreach ($retenciones as $retencion) {
                RetencionMovimiento::query()->create([
                    'movimiento_id' => $movimiento->id,
                    'tipo' => $retencion->tipo,
                    'numero' => $retencion->numero,
                    'monto_centavos' => $retencion->monto->centavos(),
                ]);
            }

            $certificados = $datos['certificados'] ?? [];

            if (is_array($certificados)) {
                foreach ($certificados as $certificado) {
                    if ($certificado instanceof UploadedFile) {
                        self::asegurarAdjuntoValido($certificado);
                        self::guardarAdjunto($movimiento, $certificado);
                    }
                }
            }

            $imputadoFinal = $montoFinal->sumar($totalRetenciones);

            if ($signo === SignoMovimiento::Ingreso && $orden instanceof OrdenTrabajo) {
                $this->imputarOrden($movimiento, $orden, $imputadoFinal, ValorOpcional::entero($datos['usuario_id'] ?? null));
            }

            if ($signo === SignoMovimiento::Egreso && $compra instanceof Compra) {
                self::imputarCompra($movimiento, $compra, $imputadoFinal);
            }

            foreach ($adelantos as $adelanto) {
                $adelanto->descontado_en_id = $movimiento->id;
                $adelanto->save();
            }

            $this->auditoria->handle(
                AccionAuditoria::Registrar,
                'movimiento',
                $movimiento->id,
                null,
                [
                    'taller_id' => $movimiento->taller_id,
                    'fecha' => $movimiento->fecha->toDateString(),
                    'signo' => $movimiento->signo->value,
                    'monto_centavos' => $movimiento->monto_centavos,
                    'retenciones_centavos' => $movimiento->retenciones_centavos,
                    'medio' => $movimiento->medio->value,
                    'orden_id' => $movimiento->orden_id,
                    'compra_id' => $movimiento->compra_id,
                ],
            );

            return $movimiento->fresh(['adjuntos', 'cliente', 'proveedor', 'trabajador', 'taller']) ?? $movimiento;
        });
    }

    private static function naturaleza(SignoMovimiento $signo, ?TipoPagoMovimiento $tipo, mixed $naturaleza): NaturalezaMovimiento
    {
        if (is_string($naturaleza) && $naturaleza !== '') {
            return NaturalezaMovimiento::from($naturaleza);
        }

        if ($signo === SignoMovimiento::Ingreso) {
            return NaturalezaMovimiento::VentaTrabajo;
        }

        return match ($tipo) {
            TipoPagoMovimiento::Proveedor => NaturalezaMovimiento::PagoProveedor,
            TipoPagoMovimiento::Adelanto, TipoPagoMovimiento::Liquidacion => NaturalezaMovimiento::PagoTrabajador,
            TipoPagoMovimiento::Gasto => NaturalezaMovimiento::GastoOperativo,
            default => NaturalezaMovimiento::Otro,
        };
    }

    private static function admiteRetenciones(SignoMovimiento $signo, ?TipoPagoMovimiento $tipo): bool
    {
        if ($signo === SignoMovimiento::Ingreso) {
            return true;
        }

        return $tipo === TipoPagoMovimiento::Proveedor;
    }

    private static function estadoInicial(MedioPago $medio, mixed $adjunto): EstadoMovimiento
    {
        if ($medio->esEfectivo()) {
            return EstadoMovimiento::Comprobado;
        }

        if (! $adjunto instanceof UploadedFile) {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'Hay que adjuntar el comprobante si el medio no es efectivo.',
            );
        }

        self::asegurarAdjuntoValido($adjunto);

        return EstadoMovimiento::Comprobado;
    }

    private static function asegurarAdjuntoValido(UploadedFile $adjunto): void
    {
        $mime = (string) $adjunto->getMimeType();
        $esValido = str_starts_with($mime, 'image/') || $mime === 'application/pdf';

        if (! $esValido || $adjunto->getSize() > 10 * 1024 * 1024) {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'El adjunto tiene que ser imagen o PDF de hasta 10 MB.',
            );
        }
    }

    private static function guardarAdjunto(Movimiento $movimiento, UploadedFile $archivo): void
    {
        $nombre = Str::uuid()->toString().'.'.$archivo->getClientOriginalExtension();
        $ruta = $archivo->storeAs('movimientos/'.$movimiento->id, $nombre, 'public');

        if (! is_string($ruta)) {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'No se pudo guardar el adjunto.',
            );
        }

        AdjuntoMovimiento::query()->create([
            'movimiento_id' => $movimiento->id,
            'archivo_path' => $ruta,
            'nombre_original' => $archivo->getClientOriginalName(),
            'content_type' => $archivo->getMimeType() ?? 'application/octet-stream',
        ]);
    }

    private static function saldoOrden(OrdenTrabajo $orden): Dinero
    {
        $cobrado = GenerarCuentaPorCobrarOT::cobradoCentavos($orden->id);

        return Dinero::deCentavos(max(0, $orden->total_centavos - $cobrado));
    }

    /**
     * Imputa el cobro a la cuenta por cobrar de la OT (si ya existe) y, al saldarla, la OT pasa a cobrado.
     */
    private function imputarOrden(Movimiento $movimiento, OrdenTrabajo $orden, Dinero $imputado, ?int $usuarioId): void
    {
        $cuota = GenerarCuentaPorCobrarOT::cuotaDe($orden->id, true);

        if ($cuota instanceof Cuota) {
            $cuota->monto_pagado_centavos = min($cuota->monto_centavos, $cuota->monto_pagado_centavos + $imputado->centavos());
            $cuota->estado = GenerarCuentaPorCobrarOT::estadoSegunSaldo($cuota->monto_centavos, $cuota->monto_pagado_centavos);
            $cuota->save();
        }

        Imputacion::query()->create([
            'movimiento_id' => $movimiento->id,
            'cuota_id' => $cuota?->id,
            'orden_id' => $orden->id,
            'monto_centavos' => $imputado->centavos(),
        ]);

        if ($movimiento->estado === EstadoMovimiento::Comprobado && self::saldoOrden($orden)->esCero()) {
            $this->marcarCobrada->handle($orden, $usuarioId);
        }
    }

    private static function imputarCompra(Movimiento $movimiento, Compra $compra, Dinero $monto): void
    {
        $restante = $monto->centavos();
        $cuotas = Cuota::query()
            ->where('referencia_tipo', 'compra')
            ->where('referencia_id', $compra->id)
            ->whereNotIn('estado', [EstadoCuota::Pagada->value, EstadoCuota::Anulada->value])
            ->orderBy('numero')
            ->lockForUpdate()
            ->get();

        foreach ($cuotas as $cuota) {
            if ($restante <= 0) {
                break;
            }

            $aplica = min($restante, $cuota->saldoCentavos());
            $cuota->monto_pagado_centavos += $aplica;
            $cuota->estado = $cuota->monto_pagado_centavos >= $cuota->monto_centavos
                ? EstadoCuota::Pagada
                : EstadoCuota::Parcial;
            $cuota->save();

            Imputacion::query()->create([
                'movimiento_id' => $movimiento->id,
                'cuota_id' => $cuota->id,
                'compra_id' => $compra->id,
                'monto_centavos' => $aplica,
            ]);
            $restante -= $aplica;
        }

        if ($restante > 0) {
            Imputacion::query()->create([
                'movimiento_id' => $movimiento->id,
                'compra_id' => $compra->id,
                'monto_centavos' => $restante,
            ]);
        }

        $compra->pagado_centavos += $monto->centavos();
        $compra->estado_pago = $compra->pagado_centavos >= $compra->total_centavos
            ? EstadoPago::Pagada
            : EstadoPago::Parcial;
        $compra->save();
    }
}
