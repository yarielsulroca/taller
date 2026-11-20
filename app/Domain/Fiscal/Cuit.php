<?php

namespace App\Domain\Fiscal;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

final readonly class Cuit
{
    /**
     * @var list<int>
     */
    private const MULTIPLICADORES = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];

    private function __construct(public string $numero) {}

    public static function de(string $valor): self
    {
        $digitos = preg_replace('/\D+/', '', $valor) ?? '';

        if (! self::esValido($digitos)) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                strlen($digitos) !== 11
                    ? 'El CUIT debe tener 11 dígitos.'
                    : 'El CUIT no es válido.',
            );
        }

        return new self($digitos);
    }

    public static function esValido(string $valor): bool
    {
        $digitos = preg_replace('/\D+/', '', $valor) ?? '';

        return strlen($digitos) === 11 && self::digitoVerificadorEsValido($digitos);
    }

    public static function aleatorio(): self
    {
        return self::deEntero(random_int(1, 99_999_999));
    }

    public static function deEntero(int $numero): self
    {
        $cuerpo = str_pad((string) abs($numero % 100_000_000), 8, '0', STR_PAD_LEFT);
        $base = '30'.$cuerpo;
        $verificador = self::digitoVerificador($base);

        if ($verificador === 10) {
            return self::deEntero($numero + 1);
        }

        return new self($base.$verificador);
    }

    public function formato(): string
    {
        return substr($this->numero, 0, 2).'-'.substr($this->numero, 2, 8).'-'.substr($this->numero, 10, 1);
    }

    public function __toString(): string
    {
        return $this->numero;
    }

    private static function digitoVerificadorEsValido(string $digitos): bool
    {
        $verificador = self::digitoVerificador(substr($digitos, 0, 10));

        return $verificador !== 10 && $verificador === (int) $digitos[10];
    }

    private static function digitoVerificador(string $diez): int
    {
        $suma = 0;

        for ($i = 0; $i < 10; $i++) {
            $suma += ((int) $diez[$i]) * self::MULTIPLICADORES[$i];
        }

        $resto = $suma % 11;
        $verificador = 11 - $resto;

        if ($verificador === 11) {
            return 0;
        }

        return $verificador;
    }
}
