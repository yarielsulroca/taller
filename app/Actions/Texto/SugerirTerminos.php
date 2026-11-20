<?php

namespace App\Actions\Texto;

use App\Domain\Texto\Normalizador;
use App\Models\Glosario;

final class SugerirTerminos
{
    /**
     * @return list<array{termino: string, usos: int}>
     */
    public function handle(string $prefijo, int $limite = 8): array
    {
        $clave = Normalizador::sinAcentos($prefijo);

        if (mb_strlen($clave) < 2) {
            return [];
        }

        return array_values(Glosario::query()
            ->activos()
            ->where('clave', 'like', $clave.'%')
            ->orderByDesc('usos')
            ->orderBy('termino')
            ->limit($limite)
            ->get(['termino', 'usos'])
            ->map(fn (Glosario $entrada): array => [
                'termino' => $entrada->termino,
                'usos' => $entrada->usos,
            ])
            ->all());
    }
}
