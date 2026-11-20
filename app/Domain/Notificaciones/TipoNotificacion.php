<?php

namespace App\Domain\Notificaciones;

use App\Domain\Roles\Rol;

enum TipoNotificacion: string
{
    case OtSinAsignar = 'ot_sin_asignar';
    case OtCambioEstado = 'ot_cambio_estado';
    case OtEnTrabajo = 'ot_en_trabajo';
    case CuotaVencida = 'cuota_vencida';
    case FacturaPendiente = 'factura_pendiente';
    case AdelantoPendiente = 'adelanto_pendiente';
    case CobroPendiente = 'cobro_pendiente';
    case VencimientoPendiente = 'vencimiento_pendiente';

    public function titulo(): string
    {
        return match ($this) {
            self::OtSinAsignar => 'OT sin asignar',
            self::OtCambioEstado => 'Cambio de estado de OT',
            self::OtEnTrabajo => 'Ya están trabajando',
            self::CuotaVencida => 'Cuota vencida',
            self::FacturaPendiente => 'Comprobante pendiente',
            self::AdelantoPendiente => 'Adelanto sin descontar',
            self::CobroPendiente => 'OT lista para cobrar',
            self::VencimientoPendiente => 'Vencimiento pendiente',
        };
    }

    public function severidad(): string
    {
        return match ($this) {
            self::OtSinAsignar,
            self::OtCambioEstado,
            self::OtEnTrabajo,
            self::CobroPendiente,
            self::VencimientoPendiente => 'aviso',
            self::CuotaVencida,
            self::FacturaPendiente,
            self::AdelantoPendiente => 'urgente',
        };
    }

    /**
     * Roles que reciben este tipo de aviso (fuente de verdad).
     *
     * @return list<Rol>
     */
    public function rolesDestino(): array
    {
        return match ($this) {
            self::OtSinAsignar => [Rol::Admin, Rol::JefeTaller],
            self::OtCambioEstado,
            self::OtEnTrabajo => [
                Rol::Admin,
                Rol::JefeTaller,
                Rol::Mecanico,
                Rol::Recepcion,
            ],
            self::CuotaVencida,
            self::FacturaPendiente,
            self::AdelantoPendiente,
            self::CobroPendiente,
            self::VencimientoPendiente => [Rol::Admin, Rol::Administracion],
        };
    }

    /**
     * @param  list<Rol>  $roles
     */
    public function esVisiblePara(array $roles): bool
    {
        foreach ($this->rolesDestino() as $destino) {
            if (in_array($destino, $roles, true)) {
                return true;
            }
        }

        return false;
    }

    public function admiteRol(Rol $rol): bool
    {
        return in_array($rol, $this->rolesDestino(), true);
    }

    /**
     * @param  list<Rol>  $roles
     * @return list<self>
     */
    public static function tiposVisiblesPara(array $roles): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $tipo): bool => $tipo->esVisiblePara($roles),
        ));
    }
}
