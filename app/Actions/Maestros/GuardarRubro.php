<?php

namespace App\Actions\Maestros;

use App\Domain\Catalogos\TipoRubro;
use App\Models\Rubro;

final class GuardarRubro
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos, ?Rubro $rubro = null): Rubro
    {
        $rubro ??= new Rubro;
        $rubro->fill([
            'nombre' => trim((string) $datos['nombre']),
            'tipo' => TipoRubro::from((string) $datos['tipo']),
        ]);
        $rubro->save();

        return $rubro;
    }
}
