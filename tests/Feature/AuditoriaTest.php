<?php

use App\Domain\Auditoria\AccionAuditoria;
use App\Domain\Ordenes\EstadoOT;
use App\Models\Auditoria;
use App\Models\Cliente;
use App\Models\Movimiento;
use App\Models\OrdenTrabajo;
use App\Models\Taller;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('registra escrituras HTTP en el libro de auditoría', function () {
    $admin = User::factory()->create();
    $taller = Taller::factory()->create();
    $cliente = Cliente::factory()->create(['nombre' => 'Cliente Auditado']);

    $this->actingAs($admin)
        ->post(route('cobros.store'), [
            'taller_id' => $taller->id,
            'cliente_id' => $cliente->id,
            'fecha' => now()->toDateString(),
            'monto' => '100.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect();

    $http = Auditoria::query()->where('accion', AccionAuditoria::HttpEscritura)->latest('id')->first();
    $dominio = Auditoria::query()->where('accion', AccionAuditoria::Registrar)->where('entidad', 'movimiento')->latest('id')->first();

    expect($http)->not->toBeNull()
        ->and($http->usuario_id)->toBe($admin->id)
        ->and($http->metodo)->toBe('POST')
        ->and($http->ruta)->toBe('cobros.store')
        ->and($http->status_http)->toBe(302)
        ->and($dominio)->not->toBeNull()
        ->and($dominio->datos_despues['monto_centavos'] ?? null)->toBe(10_000);
});

it('audita la anulación de un movimiento y la cancelación de una OT', function () {
    $admin = User::factory()->create();
    $taller = Taller::factory()->create();
    $cliente = Cliente::factory()->create();

    $this->actingAs($admin)
        ->post(route('cobros.store'), [
            'taller_id' => $taller->id,
            'cliente_id' => $cliente->id,
            'fecha' => now()->toDateString(),
            'monto' => '50.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect();

    $movimiento = Movimiento::query()->firstOrFail();

    $this->actingAs($admin)
        ->post(route('cobros.anular', $movimiento))
        ->assertRedirect();

    expect(Auditoria::query()->where('accion', AccionAuditoria::Anular)->where('entidad', 'movimiento')->exists())->toBeTrue();

    $orden = OrdenTrabajo::factory()->create(['taller_id' => $taller->id]);

    $this->actingAs($admin)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::Cancelada->value,
            'motivo' => 'Cliente desistió',
            'version' => $orden->version,
        ])
        ->assertRedirect();

    $cancelacion = Auditoria::query()
        ->where('accion', AccionAuditoria::Cancelar)
        ->where('entidad', 'orden')
        ->where('entidad_id', $orden->id)
        ->first();

    expect($cancelacion)->not->toBeNull()
        ->and($cancelacion->motivo)->toBe('Cliente desistió');
});

it('deja ver la auditoría sólo al admin y permite filtrar por nombre', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['name' => 'Auditor Principal'])->save();
    $administracion = User::factory()->administracion()->create();

    Auditoria::query()->create([
        'usuario_id' => $admin->id,
        'roles' => ['admin'],
        'accion' => AccionAuditoria::Configurar,
        'entidad' => 'taller',
        'entidad_id' => 1,
        'motivo' => 'Cambio de IVA',
        'created_at' => now(),
    ]);

    $this->actingAs($administracion)
        ->get(route('admin.auditoria'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.auditoria', ['q' => 'Principal']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/auditoria/index')
            ->has('listado.data', 1)
            ->where('listado.data.0.usuario', 'Auditor Principal'));
});
