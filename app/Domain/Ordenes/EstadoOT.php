<?php

namespace App\Domain\Ordenes;

enum EstadoOT: string
{
    case Iniciado = 'iniciado';
    case Revision = 'revision';
    case Presupuestado = 'presupuestado';
    case Rechazado = 'rechazado';
    case EnTaller = 'en_taller';
    case PendientePago = 'pendiente_pago';
    case Cobrado = 'cobrado';
    case Entregado = 'entregado';
    case Cerrada = 'cerrada';
    case Cancelada = 'cancelada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Iniciado => 'Iniciado',
            self::Revision => 'En revisión',
            self::Presupuestado => 'Presupuestado',
            self::Rechazado => 'Rechazado',
            self::EnTaller => 'En taller',
            self::PendientePago => 'Pendiente de pago',
            self::Cobrado => 'Cobrado',
            self::Entregado => 'Entregado',
            self::Cerrada => 'Cerrada',
            self::Cancelada => 'Cancelada',
        };
    }

    public function esFinal(): bool
    {
        return $this === self::Cerrada || $this === self::Cancelada;
    }

    public function esEnCurso(): bool
    {
        return ! $this->esFinal();
    }

    /**
     * Camino feliz para el seguimiento visual (sin ramas rechazado/cancelada).
     *
     * @return list<self>
     */
    public static function flujoPrincipal(): array
    {
        return [
            self::Iniciado,
            self::Revision,
            self::Presupuestado,
            self::EnTaller,
            self::PendientePago,
            self::Cobrado,
            self::Entregado,
            self::Cerrada,
        ];
    }

    public function esRama(): bool
    {
        return $this === self::Rechazado || $this === self::Cancelada;
    }

    /**
     * Tono visual para badges y el pipeline.
     */
    public function tono(): string
    {
        return match ($this) {
            self::Iniciado => 'neutral',
            self::Revision => 'info',
            self::Presupuestado => 'aviso',
            self::Rechazado, self::Cancelada => 'peligro',
            self::EnTaller => 'trabajo',
            self::PendientePago => 'aviso',
            self::Cobrado => 'ok',
            self::Entregado => 'ok',
            self::Cerrada => 'cerrado',
        };
    }
}
