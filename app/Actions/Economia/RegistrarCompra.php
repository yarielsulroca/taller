<?php

namespace App\Actions\Economia;

use App\Domain\Dinero;
use App\Domain\Economia\AlicuotaIva;
use App\Domain\Economia\CuadreIva;
use App\Domain\Economia\EstadoComprobante;
use App\Domain\Economia\EstadoCuota;
use App\Domain\Economia\EstadoPago;
use App\Domain\Economia\LineaCompra;
use App\Domain\Economia\LineaIva;
use App\Domain\Economia\NaturalezaMovimiento;
use App\Domain\Economia\OrigenComprobante;
use App\Domain\Economia\OrigenCuota;
use App\Domain\Economia\PeriodicidadCuota;
use App\Domain\Economia\PertenenciaTaller;
use App\Domain\Economia\PlanCuotas;
use App\Domain\Economia\TipoComprobante;
use App\Domain\Economia\UnicidadFiscal;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\DeterminarTipoComprobante;
use App\Domain\Proveedores\CondicionPago;
use App\Models\Compra;
use App\Models\CompraItem;
use App\Models\Comprobante;
use App\Models\ComprobanteIva;
use App\Models\Cuota;
use App\Models\OrdenTrabajo;
use App\Models\Proveedor;
use App\Models\Taller;
use App\Support\ValorOpcional;
use Illuminate\Support\Facades\DB;

final class RegistrarCompra
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos): Compra
    {
        return DB::transaction(function () use ($datos): Compra {
            $taller = Taller::query()->activos()->findOrFail((int) $datos['taller_id']);
            $proveedor = Proveedor::query()->activos()->findOrFail((int) $datos['proveedor_id']);
            $ordenId = ValorOpcional::entero($datos['orden_id'] ?? null);
            $orden = $ordenId === null ? null : OrdenTrabajo::query()->findOrFail($ordenId);
            PertenenciaTaller::asegurar($orden, $taller->id);

            $lineas = self::lineas($datos['items'] ?? []);
            $neto = Dinero::cero();
            $iva = Dinero::cero();

            foreach ($lineas as $linea) {
                $neto = $neto->sumar($linea->neto());
                $iva = $iva->sumar($linea->iva());
            }

            $total = $neto->sumar($iva);
            $condPago = CondicionPago::from((string) $datos['cond_pago']);

            $comprobante = self::comprobanteOpcional($datos, $taller, $proveedor, $neto, $iva, $total, $lineas);

            $compra = new Compra;
            $compra->proveedor()->associate($proveedor);
            $compra->fill([
                'taller_id' => $taller->id,
                'proveedor_id' => $proveedor->id,
                'orden_id' => $orden?->id,
                'comprobante_id' => $comprobante?->id,
                'fecha' => $datos['fecha'],
                'cond_pago' => $condPago,
                'fecha_vencimiento' => $datos['fecha_vencimiento'] ?? null,
                'estado_pago' => EstadoPago::Pendiente,
                'neto_centavos' => $neto->centavos(),
                'iva_centavos' => $iva->centavos(),
                'total_centavos' => $total->centavos(),
                'pagado_centavos' => 0,
            ]);
            $compra->save();

            foreach ($lineas as $linea) {
                CompraItem::query()->create([
                    'compra_id' => $compra->id,
                    'descripcion' => $linea->descripcion,
                    'cantidad' => $linea->cantidad,
                    'precio_unitario_centavos' => $linea->precioUnitario->centavos(),
                    'alicuota' => $linea->alicuota,
                    'neto_centavos' => $linea->neto()->centavos(),
                    'iva_centavos' => $linea->iva()->centavos(),
                    'subtotal_centavos' => $linea->subtotal()->centavos(),
                ]);
            }

            if ($condPago === CondicionPago::CuentaCorriente) {
                self::generarCuotas($compra, $total, $datos);
            }

            return $compra->fresh(['items', 'proveedor', 'taller', 'comprobante']) ?? $compra;
        });
    }

    /**
     * @return list<LineaCompra>
     */
    private static function lineas(mixed $items): array
    {
        if (! is_array($items) || $items === []) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'La compra necesita al menos un ítem.',
            );
        }

        $lineas = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $lineas[] = new LineaCompra(
                trim((string) $item['descripcion']),
                (string) $item['cantidad'],
                Dinero::de((string) $item['precio']),
                AlicuotaIva::from((string) $item['alicuota']),
            );
        }

        if ($lineas === []) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'La compra necesita al menos un ítem.',
            );
        }

        return $lineas;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  list<LineaCompra>  $lineas
     */
    private static function comprobanteOpcional(
        array $datos,
        Taller $taller,
        Proveedor $proveedor,
        Dinero $neto,
        Dinero $iva,
        Dinero $total,
        array $lineas,
    ): ?Comprobante {
        $tipoValor = ValorOpcional::texto($datos['tipo_comprobante'] ?? null);

        if ($tipoValor === null) {
            return null;
        }

        $tipo = TipoComprobante::from($tipoValor);

        if ($tipo->esFiscal() && $proveedor->cond_iva instanceof CondicionIva) {
            DeterminarTipoComprobante::asegurar($tipo, $proveedor->cond_iva, $taller->cond_iva);
        }

        /** @var array<string, array{neto: Dinero, iva: Dinero, alicuota: AlicuotaIva}> $agrupadas */
        $agrupadas = [];

        foreach ($lineas as $linea) {
            $clave = $linea->alicuota->value;
            $agrupadas[$clave] ??= ['neto' => Dinero::cero(), 'iva' => Dinero::cero(), 'alicuota' => $linea->alicuota];
            $agrupadas[$clave]['neto'] = $agrupadas[$clave]['neto']->sumar($linea->neto());
            $agrupadas[$clave]['iva'] = $agrupadas[$clave]['iva']->sumar($linea->iva());
        }

        $ivas = [];

        foreach ($agrupadas as $grupo) {
            $ivas[] = new LineaIva($grupo['alicuota'], $grupo['neto'], $grupo['iva']);
        }

        CuadreIva::asegurar($neto, $iva, Dinero::cero(), Dinero::cero(), $total, $ivas);

        $pto = ValorOpcional::entero($datos['pto_venta'] ?? null);
        $numero = ValorOpcional::entero($datos['numero'] ?? null);

        if ($tipo->esFiscal()) {
            if ($pto === null || $numero === null) {
                throw ExcepcionDeDominio::de(
                    CodigoError::SolicitudInvalida,
                    'La factura fiscal necesita punto de venta y número.',
                );
            }

            UnicidadFiscal::asegurar(
                Comprobante::query()
                    ->where('cuit_emisor', $proveedor->cuit)
                    ->where('tipo', $tipo->value)
                    ->where('pto_venta', $pto)
                    ->where('numero', $numero)
                    ->where('es_fiscal', true)
                    ->lockForUpdate()
                    ->exists(),
            );
        } else {
            $pto = null;
            $numero = null;
        }

        $comprobante = new Comprobante;
        $comprobante->fill([
            'taller_id' => $taller->id,
            'origen' => OrigenComprobante::Proveedor,
            'tipo' => $tipo,
            'es_fiscal' => $tipo->esFiscal(),
            'cuit_emisor' => $proveedor->cuit,
            'emisor_razon' => $proveedor->razon_social,
            'receptor_razon' => $taller->razon_social,
            'pto_venta' => $pto,
            'numero' => $numero,
            'fecha' => $datos['fecha'],
            'neto_centavos' => $neto->centavos(),
            'iva_centavos' => $iva->centavos(),
            'no_gravado_centavos' => 0,
            'percepciones_centavos' => 0,
            'total_centavos' => $total->centavos(),
            'naturaleza' => NaturalezaMovimiento::CompraRepuesto,
            'estado' => EstadoComprobante::Comprobado,
        ]);
        $comprobante->save();

        foreach ($ivas as $linea) {
            ComprobanteIva::query()->create([
                'comprobante_id' => $comprobante->id,
                'alicuota' => $linea->alicuota,
                'neto_centavos' => $linea->neto->centavos(),
                'iva_centavos' => $linea->iva->centavos(),
            ]);
        }

        return $comprobante;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private static function generarCuotas(Compra $compra, Dinero $total, array $datos): void
    {
        $cantidad = isset($datos['cantidad_cuotas']) && $datos['cantidad_cuotas'] !== ''
            ? (int) $datos['cantidad_cuotas']
            : 1;
        $periodicidad = isset($datos['periodicidad']) && $datos['periodicidad'] !== ''
            ? PeriodicidadCuota::from((string) $datos['periodicidad'])
            : PeriodicidadCuota::Mensual;
        $desde = $compra->fecha_vencimiento ?? $compra->fecha;

        foreach (PlanCuotas::generar($total, $cantidad, $periodicidad, $desde) as $cuota) {
            Cuota::query()->create([
                'taller_id' => $compra->taller_id,
                'origen' => OrigenCuota::Pago,
                'referencia_tipo' => 'compra',
                'referencia_id' => $compra->id,
                'numero' => $cuota['numero'],
                'fecha_vencimiento' => $cuota['vencimiento'],
                'monto_centavos' => $cuota['monto']->centavos(),
                'estado' => EstadoCuota::Pendiente,
            ]);
        }
    }
}
