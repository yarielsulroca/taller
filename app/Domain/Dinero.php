<?php

namespace App\Domain;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

final readonly class Dinero
{
    public const ESCALA = 2;

    private function __construct(private int $centavos) {}

    public static function cero(): self
    {
        return new self(0);
    }

    public static function deCentavos(int $centavos): self
    {
        return new self($centavos);
    }

    public static function de(int|string $valor): self
    {
        if (is_int($valor)) {
            return new self($valor * 100);
        }

        $normalizado = trim(str_replace(',', '.', $valor));

        if (preg_match('/^(?<signo>-?)(?<entero>\d+)(?:\.(?<fraccion>\d{1,2}))?$/', $normalizado, $partes) !== 1) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'El importe no es un monto válido.',
            );
        }

        $fraccion = str_pad($partes['fraccion'] ?? '0', self::ESCALA, '0');
        $centavos = ((int) $partes['entero']) * 100 + (int) $fraccion;

        if ($partes['signo'] === '-') {
            $centavos *= -1;
        }

        return new self($centavos);
    }

    public function sumar(self $otro): self
    {
        return new self($this->centavos + $otro->centavos);
    }

    public function restar(self $otro): self
    {
        return new self($this->centavos - $otro->centavos);
    }

    public function comparar(self $otro): int
    {
        return $this->centavos <=> $otro->centavos;
    }

    public function esCero(): bool
    {
        return $this->centavos === 0;
    }

    public function esNegativo(): bool
    {
        return $this->centavos < 0;
    }

    public function formato(): string
    {
        $signo = $this->centavos < 0 ? '-' : '';
        $absoluto = abs($this->centavos);

        return sprintf('%s%d.%02d', $signo, intdiv($absoluto, 100), $absoluto % 100);
    }

    public function __toString(): string
    {
        return $this->formato();
    }

    public function equals(self $otro): bool
    {
        return $this->centavos === $otro->centavos;
    }

    public function centavos(): int
    {
        return $this->centavos;
    }
}
