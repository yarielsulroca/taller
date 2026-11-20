<?php

namespace App\Actions\Texto;

use App\Domain\Texto\Normalizador;
use App\Domain\Texto\Tokenizador;
use App\Models\Glosario;

final class RegistrarTerminos
{
    public function handle(string ...$textos): void
    {
        $palabras = [];

        foreach ($textos as $texto) {
            foreach (Tokenizador::palabras($texto) as $palabra) {
                $palabras[$palabra] = true;
            }
        }

        foreach (array_keys($palabras) as $clave) {
            $entrada = Glosario::query()->where('clave', $clave)->first();

            if ($entrada instanceof Glosario) {
                $entrada->forceFill(['usos' => $entrada->usos + 1, 'activo' => true])->save();

                continue;
            }

            Glosario::query()->create([
                'termino' => $clave,
                'clave' => Normalizador::sinAcentos($clave),
                'categoria' => 'aprendido',
                'usos' => 1,
            ]);
        }
    }
}
