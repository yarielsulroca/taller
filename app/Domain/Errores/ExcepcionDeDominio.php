<?php

namespace App\Domain\Errores;

use RuntimeException;

final class ExcepcionDeDominio extends RuntimeException
{
    public function __construct(
        private CodigoError $codigo,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function de(CodigoError $codigo, string $mensaje): self
    {
        return new self($codigo, $mensaje);
    }

    public function codigo(): CodigoError
    {
        return $this->codigo;
    }

    public function status(): int
    {
        return $this->codigo->status();
    }
}
