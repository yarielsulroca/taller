<?php

namespace App\Support;

use App\Domain\Dinero;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Comprobante;
use App\Models\Movimiento;
use App\Models\Proveedor;
use App\Models\Trabajador;

final class EconomiaVista
{
    /**
     * @return array<string, mixed>
     */
    public static function compra(Compra $compra): array
    {
        $compra->loadMissing(['taller', 'proveedor', 'orden']);

        return [
            'id' => $compra->id,
            'fecha' => $compra->fecha->toDateString(),
            'taller_nombre' => $compra->taller->razon_social,
            'proveedor_nombre' => $compra->proveedor->razon_social,
            'orden_numero' => $compra->orden?->numero,
            'cond_pago' => $compra->cond_pago->value,
            'cond_pago_etiqueta' => $compra->cond_pago->etiqueta(),
            'estado_pago' => $compra->estado_pago->value,
            'estado_pago_etiqueta' => $compra->estado_pago->etiqueta(),
            'neto' => Dinero::deCentavos($compra->neto_centavos)->formato(),
            'iva' => Dinero::deCentavos($compra->iva_centavos)->formato(),
            'total' => Dinero::deCentavos($compra->total_centavos)->formato(),
            'pagado' => Dinero::deCentavos($compra->pagado_centavos)->formato(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function comprobante(Comprobante $comprobante): array
    {
        $comprobante->loadMissing(['taller']);

        return [
            'id' => $comprobante->id,
            'fecha' => $comprobante->fecha->toDateString(),
            'taller_nombre' => $comprobante->taller->razon_social,
            'origen' => $comprobante->origen->value,
            'origen_etiqueta' => $comprobante->origen->etiqueta(),
            'tipo' => $comprobante->tipo->value,
            'tipo_etiqueta' => $comprobante->tipo->etiqueta(),
            'emisor' => $comprobante->emisor_razon,
            'cuit_emisor' => $comprobante->cuit_emisor,
            'numero' => $comprobante->numero,
            'pto_venta' => $comprobante->pto_venta,
            'es_fiscal' => $comprobante->es_fiscal,
            'estado' => $comprobante->estado->value,
            'estado_etiqueta' => $comprobante->estado->etiqueta(),
            'neto' => Dinero::deCentavos($comprobante->neto_centavos)->formato(),
            'iva' => Dinero::deCentavos($comprobante->iva_centavos)->formato(),
            'total' => Dinero::deCentavos($comprobante->total_centavos)->formato(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function movimiento(Movimiento $movimiento): array
    {
        $movimiento->loadMissing(['taller', 'cliente', 'proveedor', 'trabajador', 'orden']);

        $cliente = $movimiento->getRelation('cliente');
        $proveedor = $movimiento->getRelation('proveedor');
        $trabajador = $movimiento->getRelation('trabajador');
        $contraparte = ($cliente instanceof Cliente ? $cliente->nombre : null)
            ?? ($proveedor instanceof Proveedor ? $proveedor->razon_social : null)
            ?? ($trabajador instanceof Trabajador ? $trabajador->nombre : null)
            ?? '—';

        return [
            'id' => $movimiento->id,
            'fecha' => $movimiento->fecha->toDateString(),
            'taller_nombre' => $movimiento->taller->razon_social,
            'signo' => $movimiento->signo->value,
            'signo_etiqueta' => $movimiento->signo->etiqueta(),
            'naturaleza' => $movimiento->naturaleza->value,
            'naturaleza_etiqueta' => $movimiento->naturaleza->etiqueta(),
            'contraparte' => $contraparte,
            'orden_numero' => $movimiento->orden?->numero,
            'medio' => $movimiento->medio->value,
            'medio_etiqueta' => $movimiento->medio->etiqueta(),
            'estado' => $movimiento->estado->value,
            'estado_etiqueta' => $movimiento->estado->etiqueta(),
            'es_adelanto' => $movimiento->es_adelanto,
            'monto' => Dinero::deCentavos($movimiento->monto_centavos)->formato(),
            'retenciones' => $movimiento->retenciones_centavos > 0
                ? Dinero::deCentavos($movimiento->retenciones_centavos)->formato()
                : null,
            'imputado' => Dinero::deCentavos($movimiento->imputadoCentavos())->formato(),
            'observaciones' => $movimiento->observaciones,
        ];
    }
}
