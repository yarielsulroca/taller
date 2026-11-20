<?php

namespace App\Domain\Ordenes;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

final class MaquinaEstadosOT
{
    /**
     * @return list<EstadoOT>
     */
    public static function destinos(EstadoOT $desde): array
    {
        $destinos = match ($desde) {
            EstadoOT::Iniciado => [EstadoOT::Revision, EstadoOT::Cancelada],
            EstadoOT::Revision => [EstadoOT::Presupuestado, EstadoOT::Cancelada],
            EstadoOT::Presupuestado => [EstadoOT::EnTaller, EstadoOT::Rechazado, EstadoOT::Cancelada],
            EstadoOT::Rechazado => [EstadoOT::Presupuestado, EstadoOT::Cancelada],
            EstadoOT::EnTaller => [EstadoOT::PendientePago, EstadoOT::Presupuestado, EstadoOT::Cancelada],
            EstadoOT::PendientePago => [EstadoOT::Cobrado, EstadoOT::EnTaller, EstadoOT::Cancelada],
            EstadoOT::Cobrado => [EstadoOT::Entregado, EstadoOT::Cancelada],
            EstadoOT::Entregado => [EstadoOT::Cerrada],
            EstadoOT::Cerrada => [EstadoOT::PendientePago],
            EstadoOT::Cancelada => [],
        };

        if ($desde->esEnCurso() && ! in_array(EstadoOT::Cancelada, $destinos, true)) {
            $destinos[] = EstadoOT::Cancelada;
        }

        return $destinos;
    }

    public static function puede(EstadoOT $desde, EstadoOT $hacia): bool
    {
        return in_array($hacia, self::destinos($desde), true);
    }

    public static function asegurar(EstadoOT $desde, EstadoOT $hacia): void
    {
        if (self::puede($desde, $hacia)) {
            return;
        }

        throw ExcepcionDeDominio::de(
            $desde === EstadoOT::Cerrada
                ? CodigoError::OtCerrada
                : CodigoError::EstadoInvalido,
            sprintf(
                'No se puede pasar de %s a %s.',
                $desde->etiqueta(),
                $hacia->etiqueta(),
            ),
        );
    }

    /**
     * Siguiente paso del camino feliz, si la máquina lo permite desde el estado actual.
     * Omite Cobrado: ese se alcanza por el cobro, no a mano.
     */
    public static function siguienteSugerido(EstadoOT $desde): ?EstadoOT
    {
        $flujo = EstadoOT::flujoPrincipal();
        $indice = array_search($desde, $flujo, true);

        if ($indice === false) {
            return null;
        }

        for ($i = $indice + 1; $i < count($flujo); $i++) {
            $hacia = $flujo[$i];

            if (self::puede($desde, $hacia) && self::esManual($hacia)) {
                return $hacia;
            }
        }

        return null;
    }

    /**
     * Campos que pide la UI según el destino (el servidor sigue siendo la autoridad).
     *
     * @return list<string>
     */
    public static function camposPara(EstadoOT $desde, EstadoOT $hacia): array
    {
        return match (true) {
            $hacia === EstadoOT::Revision => ['diagnostico'],
            $hacia === EstadoOT::Presupuestado => ['vigencia_dias'],
            $hacia === EstadoOT::EnTaller && $desde === EstadoOT::Presupuestado => ['aprobacion_quien', 'aprobacion_canal'],
            $hacia === EstadoOT::Cancelada, $hacia === EstadoOT::Rechazado => ['motivo'],
            $desde === EstadoOT::Cerrada => ['motivo'],
            default => [],
        };
    }

    public static function ayuda(EstadoOT $desde, EstadoOT $hacia): string
    {
        return match (true) {
            $hacia === EstadoOT::Revision => 'Cargá el diagnóstico del vehículo.',
            $hacia === EstadoOT::Presupuestado => 'Hace falta al menos una operación con precio.',
            $hacia === EstadoOT::EnTaller && $desde === EstadoOT::Presupuestado => 'Registrá quién aprobó el presupuesto.',
            $hacia === EstadoOT::PendientePago => 'Todas las operaciones tienen que estar completadas o no realizadas con motivo.',
            $hacia === EstadoOT::Cobrado => 'Se marca solo cuando el cobro salda la cuenta de la OT.',
            $hacia === EstadoOT::Entregado => 'El vehículo ya fue entregado al cliente.',
            $hacia === EstadoOT::Cerrada => 'Cierra la orden. Después sólo un admin puede reabrirla.',
            $hacia === EstadoOT::Rechazado => 'El cliente rechazó el presupuesto.',
            $hacia === EstadoOT::Cancelada => 'Indicá el motivo de la cancelación.',
            $hacia === EstadoOT::EnTaller && $desde === EstadoOT::PendientePago => 'Vuelve la OT al taller para seguir trabajando.',
            $desde === EstadoOT::Cerrada => 'Reabre la orden a pendiente de pago (sólo admin).',
            default => 'Confirmá el cambio de estado.',
        };
    }

    /**
     * Cobrado se alcanza por el cobro, no a mano desde la ficha.
     */
    public static function esManual(EstadoOT $hacia): bool
    {
        return $hacia !== EstadoOT::Cobrado;
    }
}
