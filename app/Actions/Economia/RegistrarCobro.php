<?php

namespace App\Actions\Economia;

use App\Domain\Economia\SignoMovimiento;
use App\Models\Movimiento;

final class RegistrarCobro
{
    public function __construct(private RegistrarMovimiento $registrar) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos): Movimiento
    {
        $datos['signo'] = SignoMovimiento::Ingreso->value;

        return $this->registrar->handle($datos);
    }
}
