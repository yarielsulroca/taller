<?php

namespace App\Domain\Ordenes;

use DateTimeInterface;

final readonly class NumeroOT
{
    public function __construct(public string $valor) {}

    public static function siguiente(?string $ultimoDelPeriodo, DateTimeInterface $ahora): self
    {
        $prefijo = 'OT-'.$ahora->format('ym').'-';
        $secuencia = 1;

        if (is_string($ultimoDelPeriodo) && str_starts_with($ultimoDelPeriodo, $prefijo)) {
            $secuencia = ((int) substr($ultimoDelPeriodo, strlen($prefijo))) + 1;
        }

        return new self($prefijo.str_pad((string) $secuencia, 4, '0', STR_PAD_LEFT));
    }

    public function __toString(): string
    {
        return $this->valor;
    }
}
