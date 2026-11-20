<?php

namespace App\Domain\Vehiculos;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

final readonly class Patente
{
    private function __construct(public string $valor) {}

    public static function de(string $texto): self
    {
        $normalizada = strtoupper(preg_replace('/[\s\-]+/', '', trim($texto)) ?? '');

        if (! self::formatoValido($normalizada)) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'La patente no tiene un formato argentino válido.',
            );
        }

        return new self($normalizada);
    }

    public static function formatoValido(string $normalizada): bool
    {
        return (bool) preg_match('/^(?:[A-Z]{3}\d{3}|[A-Z]{2}\d{3}[A-Z]{2})$/', $normalizada);
    }

    public function __toString(): string
    {
        return $this->valor;
    }
}
