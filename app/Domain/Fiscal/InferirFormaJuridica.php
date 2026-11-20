<?php

namespace App\Domain\Fiscal;

use App\Domain\Texto\Normalizador;

final class InferirFormaJuridica
{
    public static function de(string $razonSocial): ?FormaJuridica
    {
        $texto = ' '.Normalizador::sinAcentos($razonSocial).' ';

        return match (true) {
            self::contiene($texto, ['s.a.s', 'sas', 'sociedad anonima simplificada']) => FormaJuridica::SociedadAnonimaSimplificada,
            self::contiene($texto, ['s.r.l', 'srl', 'sociedad de responsabilidad limitada']) => FormaJuridica::SociedadResponsabilidadLimitada,
            self::contiene($texto, ['sociedad colectiva']) => FormaJuridica::SociedadColectiva,
            self::contiene($texto, ['cooperativa']) => FormaJuridica::Cooperativa,
            self::contiene($texto, ['asociacion civil']) => FormaJuridica::AsociacionCivil,
            self::contiene($texto, ['fundacion']) => FormaJuridica::Fundacion,
            self::contiene($texto, ['consorcio']) => FormaJuridica::Consorcio,
            self::contiene($texto, ['s.a', 'sociedad anonima']) => FormaJuridica::SociedadAnonima,
            default => null,
        };
    }

    /**
     * @param  list<string>  $patrones
     */
    private static function contiene(string $texto, array $patrones): bool
    {
        foreach ($patrones as $patron) {
            $escapado = preg_quote(str_replace('.', '', $patron), '/');
            $conPuntos = preg_quote($patron, '/');

            if (preg_match('/\b'.$conPuntos.'\b/', $texto) === 1) {
                return true;
            }

            if (preg_match('/\b'.$escapado.'\b/', $texto) === 1) {
                return true;
            }
        }

        return false;
    }
}
