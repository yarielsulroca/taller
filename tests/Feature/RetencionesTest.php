<?php

use App\Domain\Economia\EstadoCuota;
use App\Domain\Economia\EstadoPago;
use App\Domain\Economia\TipoRetencion;
use App\Domain\Ordenes\EstadoOT;
use App\Models\Compra;
use App\Models\Cuota;
use App\Models\Movimiento;
use App\Models\OrdenTrabajo;
use App\Models\Proveedor;
use App\Models\Taller;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

it('imputa efectivo más retenciones contra la orden y guarda los certificados', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $orden = OrdenTrabajo::factory()->create([
        'taller_id' => $taller->id,
        'estado' => EstadoOT::PendientePago,
        'total_centavos' => 100_000_00,
    ]);

    $this->actingAs($usuario)
        ->post(route('cobros.store'), [
            'taller_id' => $taller->id,
            'orden_id' => $orden->id,
            'fecha' => now()->toDateString(),
            'monto' => '97000.00',
            'medio' => 'efectivo',
            'retenciones' => [
                ['tipo' => TipoRetencion::Iibb->value, 'numero' => 'IIBB-0001', 'monto' => '2000.00'],
                ['tipo' => TipoRetencion::Ganancias->value, 'numero' => 'GAN-0001', 'monto' => '1000.00'],
            ],
            'certificados' => [UploadedFile::fake()->create('iibb.pdf', 20, 'application/pdf')],
        ])
        ->assertRedirect(route('cobros.index'));

    $movimiento = Movimiento::query()->with(['retenciones', 'adjuntos'])->firstOrFail();

    expect($movimiento->monto_centavos)->toBe(97_000_00)
        ->and($movimiento->retenciones_centavos)->toBe(3_000_00)
        ->and($movimiento->retenciones)->toHaveCount(2)
        ->and($movimiento->adjuntos)->toHaveCount(1)
        ->and($orden->refresh()->estado)->toBe(EstadoOT::Cobrado);

    $this->actingAs($usuario)
        ->get(route('cobros.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cobros/index')
            ->where('listado.data.0.monto', '97000.00')
            ->where('listado.data.0.retenciones', '3000.00')
            ->where('listado.data.0.imputado', '100000.00'));
});

it('no deja que efectivo más retenciones superen el saldo', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $orden = OrdenTrabajo::factory()->create([
        'taller_id' => $taller->id,
        'estado' => EstadoOT::PendientePago,
        'total_centavos' => 10_000_00,
    ]);

    $this->actingAs($usuario)
        ->postJson(route('cobros.store'), [
            'taller_id' => $taller->id,
            'orden_id' => $orden->id,
            'fecha' => now()->toDateString(),
            'monto' => '9500.00',
            'medio' => 'efectivo',
            'retenciones' => [
                ['tipo' => TipoRetencion::Iva->value, 'numero' => 'IVA-7', 'monto' => '600.00'],
            ],
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'cobro_excede_saldo');

    expect(Movimiento::query()->count())->toBe(0);
});

it('aplica retenciones SICORE al pagar a un proveedor y salda la compra', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $proveedor = Proveedor::factory()->create();

    $this->actingAs($usuario)
        ->post(route('compras.store'), [
            ...compraPayload($taller->id, $proveedor->id),
            'cond_pago' => 'cta_cte',
            'fecha_vencimiento' => now()->addMonth()->toDateString(),
            'cantidad_cuotas' => 1,
            'periodicidad' => 'mensual',
        ])
        ->assertRedirect();

    $compra = Compra::query()->firstOrFail();

    $this->actingAs($usuario)
        ->post(route('pagos.store'), [
            'taller_id' => $taller->id,
            'tipo' => 'proveedor',
            'proveedor_id' => $proveedor->id,
            'compra_id' => $compra->id,
            'fecha' => now()->toDateString(),
            'monto' => '111.00',
            'medio' => 'efectivo',
            'retenciones' => [
                ['tipo' => TipoRetencion::Ganancias->value, 'numero' => 'SICORE-15', 'monto' => '10.00'],
            ],
        ])
        ->assertRedirect(route('pagos.index'));

    expect($compra->refresh()->estado_pago)->toBe(EstadoPago::Pagada)
        ->and($compra->pagado_centavos)->toBe(121_00)
        ->and(Cuota::query()->where('referencia_id', $compra->id)->value('estado'))->toBe(EstadoCuota::Pagada)
        ->and((int) Movimiento::query()->sum('monto_centavos'))->toBe(111_00);
});

it('rechaza retenciones en un adelanto a trabajador', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $trabajador = Trabajador::factory()->create();

    $this->actingAs($usuario)
        ->postJson(route('pagos.store'), [
            'taller_id' => $taller->id,
            'tipo' => 'adelanto',
            'trabajador_id' => $trabajador->id,
            'fecha' => now()->toDateString(),
            'monto' => '1000.00',
            'medio' => 'efectivo',
            'retenciones' => [
                ['tipo' => TipoRetencion::Iibb->value, 'numero' => 'X', 'monto' => '10.00'],
            ],
        ])
        ->assertStatus(400)
        ->assertJsonPath('code', 'solicitud_invalida');
});
