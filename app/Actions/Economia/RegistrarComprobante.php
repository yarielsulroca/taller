<?php

namespace App\Actions\Economia;

use App\Domain\Dinero;
use App\Domain\Economia\AlicuotaIva;
use App\Domain\Economia\CuadreIva;
use App\Domain\Economia\EstadoComprobante;
use App\Domain\Economia\LineaIva;
use App\Domain\Economia\NaturalezaMovimiento;
use App\Domain\Economia\OrigenComprobante;
use App\Domain\Economia\PertenenciaTaller;
use App\Domain\Economia\TipoComprobante;
use App\Domain\Economia\UnicidadFiscal;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\Cuit;
use App\Domain\Fiscal\DeterminarTipoComprobante;
use App\Domain\Fiscal\PuntoVentaHabilitado;
use App\Models\Comprobante;
use App\Models\ComprobanteIva;
use App\Models\OrdenTrabajo;
use App\Models\Taller;
use App\Support\ValorOpcional;
use Illuminate\Support\Facades\DB;

final class RegistrarComprobante
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos): Comprobante
    {
        return DB::transaction(function () use ($datos): Comprobante {
            $taller = Taller::query()->activos()->findOrFail((int) $datos['taller_id']);
            $tipo = TipoComprobante::from((string) $datos['tipo']);
            $origen = OrigenComprobante::from((string) $datos['origen']);

            if ($origen === OrigenComprobante::Taller) {
                $datos['cuit_emisor'] = $taller->cuit;
                $datos['emisor_razon'] = $taller->razon_social;
            }

            $cuit = Cuit::de((string) $datos['cuit_emisor']);
            $lineas = self::lineas($datos['ivas'] ?? []);
            $neto = Dinero::de((string) $datos['neto']);
            $iva = Dinero::de((string) $datos['iva']);
            $noGravado = Dinero::de((string) ($datos['no_gravado'] ?? '0'));
            $percepciones = Dinero::de((string) ($datos['percepciones'] ?? '0'));
            $total = Dinero::de((string) $datos['total']);

            CuadreIva::asegurar($neto, $iva, $noGravado, $percepciones, $total, $lineas);

            $pto = ValorOpcional::entero($datos['pto_venta'] ?? null);
            $numero = ValorOpcional::entero($datos['numero'] ?? null);

            if ($tipo->esFiscal()) {
                if ($pto === null) {
                    throw ExcepcionDeDominio::de(
                        CodigoError::SolicitudInvalida,
                        'La factura fiscal necesita punto de venta y número.',
                    );
                }

                if ($origen === OrigenComprobante::Taller) {
                    PuntoVentaHabilitado::asegurar($pto, $taller->puntosVentaActivos());
                    $this->validarAbcVenta($taller, $tipo, $datos);

                    if ($numero === null) {
                        $numero = ((int) (Comprobante::query()
                            ->where('taller_id', $taller->id)
                            ->where('tipo', $tipo->value)
                            ->where('pto_venta', $pto)
                            ->max('numero') ?? 0)) + 1;
                    }
                } else {
                    $this->validarAbcCompra($taller, $tipo, $datos);
                }

                if ($numero === null) {
                    throw ExcepcionDeDominio::de(
                        CodigoError::SolicitudInvalida,
                        'La factura fiscal necesita punto de venta y número.',
                    );
                }

                UnicidadFiscal::asegurar(
                    Comprobante::query()
                        ->where('cuit_emisor', $cuit->numero)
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

            $ordenes = self::ordenes($datos['orden_ids'] ?? [], $taller->id);

            $comprobante = new Comprobante;
            $comprobante->fill([
                'taller_id' => $taller->id,
                'origen' => $origen,
                'tipo' => $tipo,
                'es_fiscal' => $tipo->esFiscal(),
                'cuit_emisor' => $cuit->numero,
                'emisor_razon' => trim((string) $datos['emisor_razon']),
                'receptor_razon' => isset($datos['receptor_razon']) ? trim((string) $datos['receptor_razon']) : null,
                'pto_venta' => $pto,
                'numero' => $numero,
                'cae' => isset($datos['cae']) ? trim((string) $datos['cae']) : null,
                'fecha' => $datos['fecha'],
                'neto_centavos' => $neto->centavos(),
                'iva_centavos' => $iva->centavos(),
                'no_gravado_centavos' => $noGravado->centavos(),
                'percepciones_centavos' => $percepciones->centavos(),
                'total_centavos' => $total->centavos(),
                'naturaleza' => isset($datos['naturaleza']) && $datos['naturaleza'] !== ''
                    ? NaturalezaMovimiento::from((string) $datos['naturaleza'])
                    : null,
                'estado' => EstadoComprobante::Comprobado,
            ]);
            $comprobante->save();

            foreach ($lineas as $linea) {
                ComprobanteIva::query()->create([
                    'comprobante_id' => $comprobante->id,
                    'alicuota' => $linea->alicuota,
                    'neto_centavos' => $linea->neto->centavos(),
                    'iva_centavos' => $linea->iva->centavos(),
                ]);
            }

            if ($ordenes !== []) {
                $comprobante->ordenes()->sync(array_map(fn (OrdenTrabajo $orden): int => $orden->id, $ordenes));
            }

            return $comprobante->fresh(['ivas', 'ordenes', 'taller']) ?? $comprobante;
        });
    }

    /**
     * @return list<LineaIva>
     */
    private static function lineas(mixed $ivas): array
    {
        if (! is_array($ivas) || $ivas === []) {
            throw ExcepcionDeDominio::de(
                CodigoError::IvaNoCuadra,
                'Hay que informar el desglose de IVA.',
            );
        }

        $lineas = [];

        foreach ($ivas as $iva) {
            if (! is_array($iva)) {
                continue;
            }

            $lineas[] = new LineaIva(
                AlicuotaIva::from((string) $iva['alicuota']),
                Dinero::de((string) $iva['neto']),
                Dinero::de((string) $iva['iva']),
            );
        }

        return $lineas;
    }

    /**
     * @return list<OrdenTrabajo>
     */
    private static function ordenes(mixed $ids, int $tallerId): array
    {
        if (! is_array($ids) || $ids === []) {
            return [];
        }

        $ordenes = [];

        foreach ($ids as $id) {
            if ($id === null || $id === '') {
                continue;
            }

            $orden = OrdenTrabajo::query()->findOrFail((int) $id);
            PertenenciaTaller::asegurar($orden, $tallerId);
            $ordenes[] = $orden;
        }

        return $ordenes;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function validarAbcVenta(Taller $taller, TipoComprobante $tipo, array $datos): void
    {
        $receptorValor = isset($datos['receptor_cond_iva']) && $datos['receptor_cond_iva'] !== ''
            ? (string) $datos['receptor_cond_iva']
            : null;

        if ($receptorValor === null) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'Hay que indicar la condición IVA del receptor.',
            );
        }

        DeterminarTipoComprobante::asegurar(
            $tipo,
            $taller->cond_iva,
            CondicionIva::from($receptorValor),
        );
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function validarAbcCompra(Taller $taller, TipoComprobante $tipo, array $datos): void
    {
        $emisorValor = isset($datos['emisor_cond_iva']) && $datos['emisor_cond_iva'] !== ''
            ? (string) $datos['emisor_cond_iva']
            : null;

        if ($emisorValor === null) {
            return;
        }

        DeterminarTipoComprobante::asegurar(
            $tipo,
            CondicionIva::from($emisorValor),
            $taller->cond_iva,
        );
    }
}
