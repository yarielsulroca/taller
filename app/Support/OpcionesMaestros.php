<?php

namespace App\Support;

use App\Domain\Catalogos\TipoRubro;
use App\Domain\Economia\AlicuotaIva;
use App\Domain\Economia\EstadoComprobante;
use App\Domain\Economia\EstadoMovimiento;
use App\Domain\Economia\EstadoPago;
use App\Domain\Economia\MedioPago;
use App\Domain\Economia\NaturalezaMovimiento;
use App\Domain\Economia\OrigenComprobante;
use App\Domain\Economia\PeriodicidadCuota;
use App\Domain\Economia\TipoComprobante;
use App\Domain\Economia\TipoPagoMovimiento;
use App\Domain\Economia\TipoRetencion;
use App\Domain\Fiscal\AmbienteArca;
use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\FormaJuridica;
use App\Domain\Fiscal\TipoDocumento;
use App\Domain\Fiscal\TipoPersona;
use App\Domain\Ordenes\CanalAprobacion;
use App\Domain\Ordenes\EstadoItem;
use App\Domain\Ordenes\EstadoOT;
use App\Domain\Ordenes\MomentoEvidencia;
use App\Domain\Ordenes\OrigenPieza;
use App\Domain\Ordenes\TipoItem;
use App\Domain\Personal\PeriodicidadPago;
use App\Domain\Personal\TipoRemuneracion;
use App\Domain\Proveedores\CondicionPago;
use App\Domain\Roles\Rol;
use App\Domain\Vehiculos\VistaFoto;
use App\Domain\Vencimientos\EstadoVencimiento;
use App\Domain\Vencimientos\PeriodicidadGasto;
use BackedEnum;

final class OpcionesMaestros
{
    /**
     * @return array<string, list<array{value: string, label: string}>>
     */
    public static function todas(): array
    {
        return [
            'cond_iva' => self::deEnum(CondicionIva::class),
            'ambiente_arca' => self::deEnum(AmbienteArca::class),
            'tipo_persona' => self::deEnum(TipoPersona::class),
            'forma_juridica' => self::deEnum(FormaJuridica::class),
            'tipo_doc' => self::deEnum(TipoDocumento::class),
            'cond_pago' => self::deEnum(CondicionPago::class),
            'tipo_remuneracion' => self::deEnum(TipoRemuneracion::class),
            'periodicidad_pago' => self::deEnum(PeriodicidadPago::class),
            'tipo_rubro' => self::deEnum(TipoRubro::class),
            'vista_foto' => self::deEnum(VistaFoto::class),
            'roles' => self::deEnum(Rol::class),
            'estado_ot' => self::deEnum(EstadoOT::class),
            'tipo_item' => self::deEnum(TipoItem::class),
            'estado_item' => self::deEnum(EstadoItem::class),
            'origen_pieza' => self::deEnum(OrigenPieza::class),
            'canal_aprobacion' => self::deEnum(CanalAprobacion::class),
            'momento_evidencia' => self::deEnum(MomentoEvidencia::class),
            'alicuota_iva' => self::deEnum(AlicuotaIva::class),
            'tipo_comprobante' => self::deEnum(TipoComprobante::class),
            'origen_comprobante' => self::deEnum(OrigenComprobante::class),
            'estado_comprobante' => self::deEnum(EstadoComprobante::class),
            'estado_pago' => self::deEnum(EstadoPago::class),
            'estado_movimiento' => self::deEnum(EstadoMovimiento::class),
            'medio_pago' => self::deEnum(MedioPago::class),
            'naturaleza_movimiento' => self::deEnum(NaturalezaMovimiento::class),
            'periodicidad_cuota' => self::deEnum(PeriodicidadCuota::class),
            'tipo_pago_movimiento' => self::deEnum(TipoPagoMovimiento::class),
            'tipo_retencion' => self::deEnum(TipoRetencion::class),
            'periodicidad_gasto' => self::deEnum(PeriodicidadGasto::class),
            'estado_vencimiento' => self::deEnum(EstadoVencimiento::class),
        ];
    }

    /**
     * @param  class-string<BackedEnum>  $enum
     * @return list<array{value: string, label: string}>
     */
    public static function deEnum(string $enum): array
    {
        $opciones = [];

        foreach ($enum::cases() as $caso) {
            $etiqueta = $caso->name;

            if (method_exists($caso, 'etiqueta')) {
                $texto = $caso->etiqueta();

                if (is_string($texto)) {
                    $etiqueta = $texto;
                }
            }

            $opciones[] = [
                'value' => (string) $caso->value,
                'label' => $etiqueta,
            ];
        }

        return $opciones;
    }
}
