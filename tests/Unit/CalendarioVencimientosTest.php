<?php

use App\Domain\Dinero;
use App\Domain\Economia\Retencion;
use App\Domain\Economia\TipoRetencion;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Personal\PeriodicidadPago;
use App\Domain\Vencimientos\CalendarioVencimientos;
use App\Domain\Vencimientos\PeriodicidadGasto;
use App\Domain\Vencimientos\SeveridadVencimiento;
use Carbon\CarbonImmutable;

function fechas(array $lista): array
{
    return array_map(fn (CarbonImmutable $fecha): string => $fecha->toDateString(), $lista);
}

it('calcula vencimientos mensuales y cae al último día si el mes no tiene el día', function () {
    $lista = CalendarioVencimientos::fechasGasto(
        PeriodicidadGasto::Mensual,
        31,
        CarbonImmutable::parse('2026-01-01'),
        null,
        CarbonImmutable::parse('2026-01-01'),
        CarbonImmutable::parse('2026-04-30'),
    );

    expect(fechas($lista))->toBe(['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30']);
});

it('respeta inicio, fin y periodicidad bimestral o anual', function () {
    $bimestral = CalendarioVencimientos::fechasGasto(
        PeriodicidadGasto::Bimestral,
        5,
        CarbonImmutable::parse('2026-01-15'),
        CarbonImmutable::parse('2026-05-31'),
        CarbonImmutable::parse('2025-12-01'),
        CarbonImmutable::parse('2026-12-31'),
    );

    expect(fechas($bimestral))->toBe(['2026-03-05', '2026-05-05']);

    $anual = CalendarioVencimientos::fechasGasto(
        PeriodicidadGasto::Anual,
        20,
        CarbonImmutable::parse('2024-06-01'),
        null,
        CarbonImmutable::parse('2026-01-01'),
        CarbonImmutable::parse('2027-12-31'),
    );

    expect(fechas($anual))->toBe(['2026-06-20', '2027-06-20']);
});

it('calcula quincenales y semanales', function () {
    $quincenal = CalendarioVencimientos::fechasGasto(
        PeriodicidadGasto::Quincenal,
        1,
        CarbonImmutable::parse('2026-02-01'),
        null,
        CarbonImmutable::parse('2026-02-10'),
        CarbonImmutable::parse('2026-03-20'),
    );

    expect(fechas($quincenal))->toBe(['2026-02-15', '2026-02-28', '2026-03-15']);

    // Día 5 = viernes.
    $semanal = CalendarioVencimientos::fechasGasto(
        PeriodicidadGasto::Semanal,
        5,
        CarbonImmutable::parse('2026-03-01'),
        null,
        CarbonImmutable::parse('2026-03-02'),
        CarbonImmutable::parse('2026-03-15'),
    );

    expect(fechas($semanal))->toBe(['2026-03-06', '2026-03-13']);
});

it('cierra sueldos el sábado, el 15 y fin de mes, o fin de mes; por jornal nunca', function () {
    $desde = CarbonImmutable::parse('2026-03-01');
    $hasta = CarbonImmutable::parse('2026-03-31');

    expect(fechas(CalendarioVencimientos::cierresSueldo(PeriodicidadPago::Semanal, $desde, $hasta)))
        ->toBe(['2026-03-07', '2026-03-14', '2026-03-21', '2026-03-28'])
        ->and(fechas(CalendarioVencimientos::cierresSueldo(PeriodicidadPago::Quincenal, $desde, $hasta)))
        ->toBe(['2026-03-15', '2026-03-31'])
        ->and(fechas(CalendarioVencimientos::cierresSueldo(PeriodicidadPago::Mensual, $desde, $hasta)))
        ->toBe(['2026-03-31'])
        ->and(CalendarioVencimientos::cierresSueldo(PeriodicidadPago::PorJornal, $desde, $hasta))
        ->toBe([]);

    $semana = CalendarioVencimientos::periodoSueldo(PeriodicidadPago::Semanal, CarbonImmutable::parse('2026-03-07'));
    $segundaQuincena = CalendarioVencimientos::periodoSueldo(PeriodicidadPago::Quincenal, CarbonImmutable::parse('2026-03-31'));

    expect($semana['desde']->toDateString())->toBe('2026-03-02')
        ->and($segundaQuincena['desde']->toDateString())->toBe('2026-03-16');
});

it('es advertencia antes de la fecha y crítico desde el día del vencimiento', function () {
    $vence = CarbonImmutable::parse('2026-03-10');

    expect(SeveridadVencimiento::para($vence, CarbonImmutable::parse('2026-03-09')))->toBe('aviso')
        ->and(SeveridadVencimiento::para($vence, CarbonImmutable::parse('2026-03-10')))->toBe('urgente')
        ->and(SeveridadVencimiento::para($vence, CarbonImmutable::parse('2026-03-12')))->toBe('urgente');
});

it('suma retenciones y rechaza certificados sin número o sin monto positivo', function () {
    $retenciones = Retencion::desdeLista([
        ['tipo' => 'iibb', 'numero' => 'A-1', 'monto' => '100.50'],
        ['tipo' => 'ganancias', 'numero' => 'G-2', 'monto' => '49.50'],
        ['tipo' => '', 'numero' => '', 'monto' => ''],
    ]);

    expect($retenciones)->toHaveCount(2)
        ->and($retenciones[0]->tipo)->toBe(TipoRetencion::Iibb)
        ->and(Retencion::total($retenciones)->equals(Dinero::de('150.00')))->toBeTrue()
        ->and(Retencion::desdeLista(null))->toBe([]);

    expect(fn () => new Retencion(TipoRetencion::Iva, '', Dinero::de('10')))
        ->toThrow(ExcepcionDeDominio::class);
    expect(fn () => new Retencion(TipoRetencion::Iva, 'X', Dinero::de('0')))
        ->toThrow(ExcepcionDeDominio::class);
});
