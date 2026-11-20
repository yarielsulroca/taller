<?php

use App\Domain\Economia\EstadoCuota;
use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Ordenes\EstadoItem;
use App\Domain\Ordenes\EstadoOT;
use App\Domain\Ordenes\TipoItem;
use App\Models\Comprobante;
use App\Models\Cuota;
use App\Models\Movimiento;
use App\Models\Notificacion;
use App\Models\OrdenTrabajo;
use App\Models\Taller;
use App\Models\User;
use App\Models\Vehiculo;

it('recorre abrir OT, presupuestar, facturar, cobrar y cerrar en un mismo taller', function () {
    $admin = User::factory()->create();
    $taller = Taller::factory()->create();
    $vehiculo = Vehiculo::factory()->create();

    $this->actingAs($admin)
        ->post(route('ordenes.store'), [
            'taller_id' => $taller->id,
            'vehiculo_id' => $vehiculo->id,
            'km_ingreso' => $vehiculo->km_actual,
            'motivo' => 'Service completo',
        ])
        ->assertRedirect();

    $orden = OrdenTrabajo::query()->firstOrFail();

    $this->actingAs($admin)
        ->post(route('ordenes.items.store', $orden), [
            'tipo' => TipoItem::ManoObra->value,
            'descripcion' => 'Service 10.000 km',
            'cantidad' => '1',
            'precio_unitario' => '25000.00',
            'costo_unitario' => '8000.00',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::Revision->value,
            'diagnostico' => 'Filtros y aceite',
            'version' => $orden->fresh()->version,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::Presupuestado->value,
            'version' => $orden->fresh()->version,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::EnTaller->value,
            'aprobacion_quien' => 'Dueño del auto',
            'aprobacion_canal' => 'presencial',
            'version' => $orden->fresh()->version,
        ])
        ->assertRedirect();

    $item = $orden->fresh()->items()->firstOrFail();
    $this->actingAs($admin)
        ->post(route('ordenes.items.marcar', [$orden, $item]), [
            'estado' => EstadoItem::Completado->value,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('facturacion.store'), [
            ...comprobantePayload($taller),
            'orden_ids' => [$orden->id],
        ])
        ->assertRedirect();

    expect(Comprobante::query()->where('taller_id', $taller->id)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::PendientePago->value,
            'version' => $orden->fresh()->version,
        ])
        ->assertRedirect();

    $orden = $orden->fresh();
    $cuota = Cuota::query()->where('referencia_tipo', 'orden')->where('referencia_id', $orden->id)->firstOrFail();

    expect($orden->estado)->toBe(EstadoOT::PendientePago)
        ->and($orden->total_centavos)->toBe(2_500_000)
        ->and($cuota->taller_id)->toBe($taller->id)
        ->and($cuota->monto_centavos)->toBe(2_500_000)
        ->and(Notificacion::query()->where('tipo', TipoNotificacion::CobroPendiente)->count())->toBeGreaterThan(0);

    $this->actingAs($admin)
        ->post(route('cobros.store'), [
            'taller_id' => $taller->id,
            'orden_id' => $orden->id,
            'fecha' => now()->toDateString(),
            'monto' => '25000.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect();

    $orden = $orden->fresh();

    expect($orden->estado)->toBe(EstadoOT::Cobrado)
        ->and($cuota->refresh()->estado)->toBe(EstadoCuota::Pagada)
        ->and(Movimiento::query()->where('orden_id', $orden->id)->sum('monto_centavos'))->toBe(2_500_000);

    $this->actingAs($admin)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::Entregado->value,
            'version' => $orden->version,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::Cerrada->value,
            'version' => $orden->fresh()->version,
        ])
        ->assertRedirect();

    expect($orden->fresh()->estado)->toBe(EstadoOT::Cerrada);
});

it('rechaza imputar una OT a un cobro de otro taller', function () {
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

    expect(Movimiento::query()->count())->toBe(0);
});
