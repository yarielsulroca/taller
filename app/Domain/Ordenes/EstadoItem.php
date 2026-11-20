<?php

namespace App\Domain\Ordenes;

enum EstadoItem: string
{
    case Pendiente = 'pendiente';
    case EnCurso = 'en_curso';
    case Completado = 'completado';
    case NoRealizado = 'no_realizado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::EnCurso => 'En curso',
            self::Completado => 'Completado',
            self::NoRealizado => 'No realizado',
        };
    }

    public function estaCerrado(): bool
    {
        return $this === self::Completado || $this === self::NoRealizado;
    }
}
