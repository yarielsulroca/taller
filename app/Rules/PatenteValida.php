<?php

namespace App\Rules;

use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Vehiculos\Patente;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class PatenteValida implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('La patente no tiene un formato argentino válido.');

            return;
        }

        try {
            Patente::de($value);
        } catch (ExcepcionDeDominio) {
            $fail('La patente no tiene un formato argentino válido.');
        }
    }
}
