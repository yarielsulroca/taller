<?php

use App\Domain\Fiscal\FormaJuridica;
use App\Domain\Fiscal\InferirFormaJuridica;

it('infiere la forma jurídica desde la razón social', function () {
    expect(InferirFormaJuridica::de('Acme S.A.S.'))->toBe(FormaJuridica::SociedadAnonimaSimplificada)
        ->and(InferirFormaJuridica::de('Taller Pérez S.R.L.'))->toBe(FormaJuridica::SociedadResponsabilidadLimitada)
        ->and(InferirFormaJuridica::de('Motores del Sur S.A.'))->toBe(FormaJuridica::SociedadAnonima)
        ->and(InferirFormaJuridica::de('Consorcio Calle 12'))->toBe(FormaJuridica::Consorcio)
        ->and(InferirFormaJuridica::de('Juan Pérez'))->toBeNull();
});
