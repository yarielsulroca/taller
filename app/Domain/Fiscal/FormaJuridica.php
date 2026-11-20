<?php

namespace App\Domain\Fiscal;

enum FormaJuridica: string
{
    case SociedadAnonima = 'sa';
    case SociedadResponsabilidadLimitada = 'srl';
    case SociedadAnonimaSimplificada = 'sas';
    case SociedadColectiva = 'sociedad_colectiva';
    case Cooperativa = 'cooperativa';
    case AsociacionCivil = 'asociacion_civil';
    case Fundacion = 'fundacion';
    case Consorcio = 'consorcio';

    public function etiqueta(): string
    {
        return match ($this) {
            self::SociedadAnonima => 'S.A.',
            self::SociedadResponsabilidadLimitada => 'S.R.L.',
            self::SociedadAnonimaSimplificada => 'S.A.S.',
            self::SociedadColectiva => 'Sociedad Colectiva',
            self::Cooperativa => 'Cooperativa',
            self::AsociacionCivil => 'Asociación Civil',
            self::Fundacion => 'Fundación',
            self::Consorcio => 'Consorcio',
        };
    }
}
