<?php

namespace App\Actions\Texto;

use App\Domain\Texto\Distancia;
use App\Domain\Texto\Tokenizador;
use App\Models\Glosario;

final class CorregirTexto
{
    /**
     * @return list<array{palabra: string, sugerencias: list<string>}>
     */
    public function handle(string $texto): array
    {
        $vocabulario = Glosario::query()
            ->activos()
            ->get(['termino', 'clave', 'usos']);

        if ($vocabulario->isEmpty()) {
            return [];
        }

        $claves = $vocabulario->map(fn (Glosario $entrada): string => $entrada->clave)->all();
        $desconocidas = [];

        foreach (Tokenizador::palabras($texto) as $palabra) {
            if (in_array($palabra, $claves, true) || isset($desconocidas[$palabra])) {
                continue;
            }

            $sugerencias = $this->sugerencias($palabra, array_values($vocabulario->all()));

            if ($sugerencias !== []) {
                $desconocidas[$palabra] = [
                    'palabra' => $palabra,
                    'sugerencias' => $sugerencias,
                ];
            }
        }

        return array_values($desconocidas);
    }

    /**
     * @param  list<Glosario>  $vocabulario
     * @return list<string>
     */
    private function sugerencias(string $palabra, array $vocabulario): array
    {
        $umbral = Distancia::umbral(strlen($palabra));
        $candidatos = [];

        foreach ($vocabulario as $entrada) {
            $distancia = Distancia::levenshtein($palabra, $entrada->clave);

            if ($distancia > 0 && $distancia <= $umbral) {
                $candidatos[] = [
                    'termino' => $entrada->termino,
                    'distancia' => $distancia,
                    'usos' => $entrada->usos,
                ];
            }
        }

        usort($candidatos, function (array $a, array $b): int {
            return $a['distancia'] <=> $b['distancia'] ?: $b['usos'] <=> $a['usos'];
        });

        return array_slice(array_column($candidatos, 'termino'), 0, 3);
    }
}
