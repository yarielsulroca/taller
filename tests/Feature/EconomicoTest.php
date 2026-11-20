<?php

use App\Domain\Economia\EstadoMovimiento;
use App\Domain\Economia\EstadoPago;
use App\Domain\Ordenes\EstadoOT;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Cuota;
use App\Models\Movimiento;
use App\Models\OrdenTrabajo;
use App\Models\Proveedor;
use App\Models\Taller;
use App\Models\Trabajador;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('registra una compra y la encuentra por el nombre del proveedor', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $proveedor = Proveedor::factory()->create(['razon_social' => 'Repuestos Pérez']);

    $this->actingAs($usuario)
        ->post(route('compras.store'), compraPayload($taller->id, $proveedor->id))
        ->assertRedirect(route('compras.index'));

    $compra = Compra::query()->first();

    expect($compra)->not->toBeNull()
        ->and($compra->taller_id)->toBe($taller->id)
        ->and($compra->total_centavos)->toBe(121_00);

    $this->actingAs($usuario)
        ->get(route('compras.index', ['q' => 'perez']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('compras/index')
            ->has('listado.data', 1)
            ->where('listado.data.0.proveedor_nombre', 'Repuestos Pérez'),
        );
});

it('rechaza una compra si la orden es de otro taller', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $otro = Taller::factory()->create();
    $proveedor = Proveedor::factory()->create();
    $orden = OrdenTrabajo::factory()->create(['taller_id' => $otro->id]);

    $this->actingAs($usuario)
        ->postJson(route('compras.store'), compraPayload($taller->id, $proveedor->id, $orden->id))
        ->assertStatus(409)
        ->assertJsonPath('code', 'taller_distinto');
});

it('rechaza una factura fiscal duplicada', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $payload = comprobantePayload($taller);

    $this->actingAs($usuario)
        ->post(route('facturacion.store'), $payload)
        ->assertRedirect(route('facturacion.index'));

    $this->actingAs($usuario)
        ->postJson(route('facturacion.store'), $payload)
        ->assertStatus(409)
        ->assertJsonPath('code', 'factura_duplicada');
});

it('rechaza un comprobante cuyo IVA no cuadra', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();

    $this->actingAs($usuario)
        ->postJson(route('facturacion.store'), [
            ...comprobantePayload($taller),
            'iva' => '20.00',
            'ivas' => [[
                'alicuota' => '21',
                'neto' => '100.00',
                'iva' => '20.00',
            ]],
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'iva_no_cuadra');
});

it('deja comprobado un cobro en efectivo', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $cliente = Cliente::factory()->create(['nombre' => 'Juan Pérez']);

    $this->actingAs($usuario)
        ->post(route('cobros.store'), [
            'taller_id' => $taller->id,
            'cliente_id' => $cliente->id,
            'fecha' => now()->toDateString(),
            'monto' => '1500.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect(route('cobros.index'));

    $movimiento = Movimiento::query()->first();

    expect($movimiento)->not->toBeNull()
        ->and($movimiento->estado)->toBe(EstadoMovimiento::Comprobado)
        ->and($movimiento->adjuntos)->toHaveCount(0);

    $this->actingAs($usuario)
        ->get(route('cobros.index', ['q' => 'perez']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cobros/index')
            ->has('listado.data', 1),
        );
});

it('exige archivo si el cobro no es en efectivo', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();

    $this->actingAs($usuario)
        ->postJson(route('cobros.store'), [
            'taller_id' => $taller->id,
            'fecha' => now()->toDateString(),
            'monto' => '1500.00',
            'medio' => 'transferencia',
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'archivo_invalido');
});

it('no deja cobrar más que el saldo de la orden', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $orden = OrdenTrabajo::factory()->create([
        'taller_id' => $taller->id,
        'estado' => EstadoOT::PendientePago,
        'total_centavos' => 10_000,
    ]);

    $this->actingAs($usuario)
        ->postJson(route('cobros.store'), [
            'taller_id' => $taller->id,
            'orden_id' => $orden->id,
            'fecha' => now()->toDateString(),
            'monto' => '150.00',
            'medio' => 'efectivo',
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'cobro_excede_saldo');
});

it('arma cuotas en una compra a cuenta corriente', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $proveedor = Proveedor::factory()->create();

    $this->actingAs($usuario)
        ->post(route('compras.store'), [
            ...compraPayload($taller->id, $proveedor->id),
            'cond_pago' => 'cta_cte',
            'fecha_vencimiento' => now()->toDateString(),
            'cantidad_cuotas' => 3,
            'periodicidad' => 'mensual',
        ])
        ->assertRedirect(route('compras.index'));

    expect(Cuota::query()->count())->toBe(3)
        ->and(Cuota::query()->sum('monto_centavos'))->toBe(121_00);
});

it('descuenta adelantos en la liquidación', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $trabajador = Trabajador::factory()->create(['nombre' => 'Ana Gómez']);

    $this->actingAs($usuario)
        ->post(route('pagos.store'), [
            'taller_id' => $taller->id,
            'trabajador_id' => $trabajador->id,
            'tipo' => 'adelanto',
            'fecha' => now()->toDateString(),
            'monto' => '300.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect(route('pagos.index'));

    $this->actingAs($usuario)
        ->post(route('pagos.store'), [
            'taller_id' => $taller->id,
            'trabajador_id' => $trabajador->id,
            'tipo' => 'liquidacion',
            'fecha' => now()->toDateString(),
            'monto' => '1000.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect(route('pagos.index'));

    $adelanto = Movimiento::query()->where('es_adelanto', true)->first();
    $liquidacion = Movimiento::query()->where('es_adelanto', false)->where('naturaleza', 'pago_trabajador')->latest('id')->first();

    expect($adelanto?->descontado_en_id)->toBe($liquidacion?->id)
        ->and($liquidacion?->monto_centavos)->toBe(70_000);
});

it('imputa un pago a la compra y actualiza el estado', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $proveedor = Proveedor::factory()->create();

    $this->actingAs($usuario)
        ->post(route('compras.store'), compraPayload($taller->id, $proveedor->id));

    $compra = Compra::query()->firstOrFail();

    $this->actingAs($usuario)
        ->post(route('pagos.store'), [
            'taller_id' => $taller->id,
            'proveedor_id' => $proveedor->id,
            'compra_id' => $compra->id,
            'tipo' => 'proveedor',
            'fecha' => now()->toDateString(),
            'monto' => '121.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect(route('pagos.index'));

    expect($compra->refresh()->estado_pago)->toBe(EstadoPago::Pagada)
        ->and($compra->pagado_centavos)->toBe(121_00);
});

it('niega compras al mecánico puro', function () {
    $usuario = User::factory()->mecanico()->create();

    $this->actingAs($usuario)
        ->get(route('compras.index'))
        ->assertForbidden();
});
