<?php

use App\Domain\Auditoria\AccionAuditoria;
use App\Models\Auditoria;
use App\Models\Cliente;
use App\Models\Movimiento;
use App\Models\PeriodoCerrado;
use App\Models\Taller;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('cierra un período por taller, bloquea movimientos y no afecta a otro taller', function () {
    $admin = User::factory()->create();
    $taller = Taller::factory()->create(['razon_social' => 'Taller Norte']);
    $otro = Taller::factory()->create(['razon_social' => 'Taller Sur']);
    $cliente = Cliente::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.periodos.store'), [
            'taller_id' => $taller->id,
            'desde' => now()->startOfMonth()->toDateString(),
            'hasta' => now()->endOfMonth()->toDateString(),
            'motivo' => 'Cierre de mes',
        ])
        ->assertRedirect(route('admin.periodos', ['taller' => $taller->id]));

    expect(PeriodoCerrado::query()->vigentes()->where('taller_id', $taller->id)->count())->toBe(1)
        ->and(Auditoria::query()->where('accion', AccionAuditoria::CerrarPeriodo)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->postJson(route('cobros.store'), [
            'taller_id' => $taller->id,
            'cliente_id' => $cliente->id,
            'fecha' => now()->toDateString(),
            'monto' => '100.00',
            'medio' => 'efectivo',
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'periodo_cerrado');

    $this->actingAs($admin)
        ->post(route('cobros.store'), [
            'taller_id' => $otro->id,
            'cliente_id' => $cliente->id,
            'fecha' => now()->toDateString(),
            'monto' => '100.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect(route('cobros.index'));
});

it('bloquea la anulación de un movimiento ya cerrado y permite reabrir', function () {
    $admin = User::factory()->create();
    $taller = Taller::factory()->create();
    $cliente = Cliente::factory()->create();

    $this->actingAs($admin)
        ->post(route('cobros.store'), [
            'taller_id' => $taller->id,
            'cliente_id' => $cliente->id,
            'fecha' => now()->toDateString(),
            'monto' => '80.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect();

    $movimiento = Movimiento::query()->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.periodos.store'), [
            'taller_id' => $taller->id,
            'desde' => now()->startOfMonth()->toDateString(),
            'hasta' => now()->endOfMonth()->toDateString(),
        ])
        ->assertRedirect();

    $periodo = PeriodoCerrado::query()->firstOrFail();

    $this->actingAs($admin)
        ->postJson(route('cobros.anular', $movimiento))
        ->assertStatus(409)
        ->assertJsonPath('code', 'periodo_cerrado');

    $this->actingAs($admin)
        ->post(route('admin.periodos.reabrir', $periodo), ['motivo' => 'Había un error'])
        ->assertRedirect();

    expect($periodo->refresh()->estaVigente())->toBeFalse()
        ->and(Auditoria::query()->where('accion', AccionAuditoria::ReabrirPeriodo)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->post(route('cobros.anular', $movimiento))
        ->assertRedirect();
});

it('niega el cierre de período a administración y lista los vigentes', function () {
    $admin = User::factory()->create();
    $administracion = User::factory()->administracion()->create();
    $taller = Taller::factory()->create();

    PeriodoCerrado::factory()->create(['taller_id' => $taller->id]);

    $this->actingAs($administracion)
        ->get(route('admin.periodos'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.periodos', ['taller' => $taller->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/periodos/index')
            ->has('listado.data', 1)
            ->where('listado.data.0.taller_nombre', $taller->razon_social));
});

it('rechaza un rango que se solapa con otro período vigente', function () {
    $admin = User::factory()->create();
    $taller = Taller::factory()->create();

    PeriodoCerrado::factory()->create([
        'taller_id' => $taller->id,
        'desde' => '2026-01-01',
        'hasta' => '2026-01-31',
    ]);

    $this->actingAs($admin)
        ->postJson(route('admin.periodos.store'), [
            'taller_id' => $taller->id,
            'desde' => '2026-01-15',
            'hasta' => '2026-02-15',
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'estado_invalido');
});
