<?php

use App\Domain\Economia\EstadoCuota;
use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Ordenes\EstadoItem;
use App\Domain\Ordenes\EstadoOT;
use App\Domain\Roles\Rol;
use App\Models\Cuota;
use App\Models\ItemOT;
use App\Models\Notificacion;
use App\Models\OrdenTrabajo;
use App\Models\Taller;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function ordenEnTaller(Taller $taller, int $totalCentavos = 50_000_00): OrdenTrabajo
{
    $orden = OrdenTrabajo::factory()->create([
        'taller_id' => $taller->id,
        'estado' => EstadoOT::EnTaller,
        'total_centavos' => $totalCentavos,
        'aprobacion_quien' => 'Cliente',
        'aprobacion_en' => now(),
    ]);

    ItemOT::factory()->create([
        'orden_id' => $orden->id,
        'precio_unitario_centavos' => $totalCentavos,
        'subtotal_centavos' => $totalCentavos,
        'estado' => EstadoItem::Completado,
    ]);

    return $orden;
}

it('genera la cuenta por cobrar al validar el cierre y avisa a admin y administración', function () {
    $usuario = User::factory()->jefeTaller()->create();
    $taller = Taller::factory()->create();
    $orden = ordenEnTaller($taller);

    $this->actingAs($usuario)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::PendientePago->value,
            'version' => $orden->version,
        ])
        ->assertRedirect();

    $cuota = Cuota::query()->where('referencia_tipo', 'orden')->where('referencia_id', $orden->id)->firstOrFail();

    expect($cuota->taller_id)->toBe($taller->id)
        ->and($cuota->monto_centavos)->toBe(50_000_00)
        ->and($cuota->estado)->toBe(EstadoCuota::Pendiente)
        ->and($cuota->fecha_vencimiento->toDateString())->toBe(now()->toDateString());

    $avisos = Notificacion::query()->where('tipo', TipoNotificacion::CobroPendiente)->get();

    expect($avisos)->toHaveCount(2)
        ->and($avisos->pluck('rol_destino')->sort()->values()->all())->toBe([Rol::Admin->value, Rol::Administracion->value])
        ->and($avisos->first()?->mensaje)->toContain('50000.00');

    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('finanzas.cuentas-por-cobrar', ['taller' => $taller->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('finanzas/cuentas')
            ->has('listado', 1)
            ->where('listado.0.saldo', '50000.00'));
});

it('al saldar la cuenta la OT pasa sola a cobrado y los avisos quedan leídos', function () {
    $jefe = User::factory()->jefeTaller()->create();
    $admin = User::factory()->create();
    $taller = Taller::factory()->create();
    $orden = ordenEnTaller($taller, 10_000_00);

    $this->actingAs($jefe)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::PendientePago->value,
            'version' => $orden->version,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('cobros.store'), [
            'taller_id' => $taller->id,
            'orden_id' => $orden->id,
            'fecha' => now()->toDateString(),
            'monto' => '4000.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect();

    expect($orden->refresh()->estado)->toBe(EstadoOT::PendientePago)
        ->and(Cuota::query()->where('referencia_id', $orden->id)->value('estado'))->toBe(EstadoCuota::Parcial);

    $this->actingAs($admin)
        ->post(route('cobros.store'), [
            'taller_id' => $taller->id,
            'orden_id' => $orden->id,
            'fecha' => now()->toDateString(),
            'monto' => '6000.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect();

    expect($orden->refresh()->estado)->toBe(EstadoOT::Cobrado)
        ->and(Cuota::query()->where('referencia_id', $orden->id)->value('estado'))->toBe(EstadoCuota::Pagada)
        ->and(Notificacion::query()->where('tipo', TipoNotificacion::CobroPendiente)->where('leida', false)->count())->toBe(0)
        ->and($orden->transiciones()->where('hacia', EstadoOT::Cobrado->value)->exists())->toBeTrue();
});

it('no deja cobrar contra la OT desde otro taller', function () {
    $admin = User::factory()->create();
    $taller = Taller::factory()->create();
    $otro = Taller::factory()->create();
    $orden = OrdenTrabajo::factory()->create([
        'taller_id' => $taller->id,
        'estado' => EstadoOT::PendientePago,
        'total_centavos' => 10_000_00,
    ]);

    $this->actingAs($admin)
        ->postJson(route('cobros.store'), [
            'taller_id' => $otro->id,
            'orden_id' => $orden->id,
            'fecha' => now()->toDateString(),
            'monto' => '100.00',
            'medio' => 'efectivo',
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'taller_distinto');
});

it('el mecánico no recibe el aviso de cobro', function () {
    $jefe = User::factory()->jefeTaller()->create();
    $mecanico = User::factory()->mecanico()->create();
    $taller = Taller::factory()->create();
    $orden = ordenEnTaller($taller);

    $this->actingAs($jefe)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::PendientePago->value,
            'version' => $orden->version,
        ])
        ->assertRedirect();

    expect(Notificacion::query()->visiblesPara($mecanico)->where('tipo', TipoNotificacion::CobroPendiente)->count())->toBe(0);
});
