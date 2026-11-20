<?php

use App\Models\Taller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * @return array<string, mixed>
 */
function compraPayload(int $tallerId, int $proveedorId, ?int $ordenId = null): array
{
    return [
        'taller_id' => $tallerId,
        'proveedor_id' => $proveedorId,
        'orden_id' => $ordenId,
        'fecha' => now()->toDateString(),
        'cond_pago' => 'contado',
        'items' => [[
            'descripcion' => 'Filtro de aceite',
            'cantidad' => '1.00',
            'precio' => '100.00',
            'alicuota' => '21',
        ]],
    ];
}

/**
 * @return array<string, mixed>
 */
function comprobantePayload(Taller $taller): array
{
    return [
        'taller_id' => $taller->id,
        'origen' => 'taller',
        'tipo' => 'factura_c',
        'cuit_emisor' => $taller->cuit,
        'emisor_razon' => $taller->razon_social,
        'receptor_cond_iva' => 'cf',
        'pto_venta' => 1,
        'numero' => 1,
        'fecha' => now()->toDateString(),
        'neto' => '100.00',
        'iva' => '21.00',
        'no_gravado' => '0',
        'percepciones' => '0',
        'total' => '121.00',
        'ivas' => [[
            'alicuota' => '21',
            'neto' => '100.00',
            'iva' => '21.00',
        ]],
    ];
}
