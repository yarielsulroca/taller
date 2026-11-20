<?php

namespace App\Rules;

use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Fiscal\Cuit;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class CuitValido implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_numeric($value)) {
            $fail('El CUIT no es válido.');

            return;
        }

        try {
            Cuit::de((string) $value);
        } catch (ExcepcionDeDominio) {
            $fail('El CUIT no es válido.');
        }
    }
}
