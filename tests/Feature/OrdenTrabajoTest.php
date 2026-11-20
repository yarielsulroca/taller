<?php

use App\Domain\Ordenes\EstadoOT;
use App\Domain\Ordenes\TipoItem;
use App\Models\Cliente;
use App\Models\EvidenciaOT;
use App\Models\OrdenTrabajo;
use App\Models\Taller;
use App\Models\User;
use App\Models\Vehiculo;
use Inertia\Testing\AssertableInertia as Assert;

it('redirige al login si no hay sesión', function () {
    $this->get(route('ordenes.index'))
        ->assertRedirect(route('login'));
});

it('abre una orden en un taller y no la deja cambiar de taller', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $otro = Taller::factory()->create();
    $vehiculo = Vehiculo::factory()->create(['km_actual' => 1000]);

    $this->actingAs($usuario)
        ->post(route('ordenes.store'), [
            'taller_id' => $taller->id,
            'vehiculo_id' => $vehiculo->id,
            'km_ingreso' => 1000,
            'motivo' => 'Ruido en el motor',
        ])
        ->assertRedirect();

    $orden = OrdenTrabajo::query()->first();

    expect($orden)->not->toBeNull()
        ->and($orden->taller_id)->toBe($taller->id)
        ->and($orden->cliente_id)->toBe($vehiculo->cliente_id)
        ->and($orden->numero)->toStartWith('OT-'.now()->format('ym').'-');

    $this->actingAs($usuario)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::Revision->value,
            'diagnostico' => 'Correa',
            'taller_id' => $otro->id,
            'version' => $orden->version,
        ])
        ->assertRedirect();

    expect($orden->refresh()->taller_id)->toBe($taller->id)
        ->and($orden->estado)->toBe(EstadoOT::Revision);
});

it('numera las órdenes por taller', function () {
    $usuario = User::factory()->create();
    $tallerA = Taller::factory()->create();
    $tallerB = Taller::factory()->create();
    $vehiculoA = Vehiculo::factory()->create(['km_actual' => 10]);
    $vehiculoB = Vehiculo::factory()->create(['km_actual' => 20]);
    $vehiculoC = Vehiculo::factory()->create(['km_actual' => 30]);
    $prefijo = 'OT-'.now()->format('ym').'-';

    $this->actingAs($usuario)
        ->post(route('ordenes.store'), [
            'taller_id' => $tallerA->id,
            'vehiculo_id' => $vehiculoA->id,
            'km_ingreso' => 10,
            'motivo' => 'Primera del taller A',
        ])
        ->assertRedirect();

    $this->actingAs($usuario)
        ->post(route('ordenes.store'), [
            'taller_id' => $tallerB->id,
            'vehiculo_id' => $vehiculoB->id,
            'km_ingreso' => 20,
            'motivo' => 'Primera del taller B',
        ])
        ->assertRedirect();

    $this->actingAs($usuario)
        ->post(route('ordenes.store'), [
            'taller_id' => $tallerA->id,
            'vehiculo_id' => $vehiculoC->id,
            'km_ingreso' => 30,
            'motivo' => 'Segunda del taller A',
        ])
        ->assertRedirect();

    expect(OrdenTrabajo::query()->where('taller_id', $tallerA->id)->orderBy('id')->pluck('numero')->all())
        ->toBe([$prefijo.'0001', $prefijo.'0002'])
        ->and(OrdenTrabajo::query()->where('taller_id', $tallerB->id)->value('numero'))
        ->toBe($prefijo.'0001');
});

it('busca órdenes por número, patente y cliente', function () {
    $usuario = User::factory()->create();
    $cliente = Cliente::factory()->create(['nombre' => 'Juan Pérez']);
    $vehiculo = Vehiculo::factory()->create([
        'patente' => 'AB123CD',
        'cliente_id' => $cliente->id,
    ]);
    $taller = Taller::factory()->create(['razon_social' => 'Taller Norte']);
    $orden = OrdenTrabajo::factory()->create([
        'taller_id' => $taller->id,
        'vehiculo_id' => $vehiculo->id,
        'motivo' => 'Frenos',
    ]);
    OrdenTrabajo::factory()->create();

    $this->actingAs($usuario)
        ->get(route('ordenes.index', ['q' => 'perez']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ordenes/index')
            ->has('listado.data', 1)
            ->where('listado.data.0.numero', $orden->numero)
            ->where('listado.data.0.taller_nombre', 'Taller Norte'),
        );

    $this->actingAs($usuario)
        ->getJson(route('buscar', ['recurso' => 'ordenes', 'q' => 'perez']))
        ->assertOk()
        ->assertJsonCount(1, 'resultados')
        ->assertJsonPath('resultados.0.etiqueta', $orden->numero);
});

it('rechaza otra orden en curso del mismo vehículo', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $vehiculo = Vehiculo::factory()->create(['km_actual' => 100]);
    OrdenTrabajo::factory()->create([
        'taller_id' => $taller->id,
        'vehiculo_id' => $vehiculo->id,
    ]);

    $this->actingAs($usuario)
        ->postJson(route('ordenes.store'), [
            'taller_id' => $taller->id,
            'vehiculo_id' => $vehiculo->id,
            'km_ingreso' => 100,
            'motivo' => 'Otra intervención',
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'ot_en_curso');
});

it('rechaza un km de ingreso menor al del vehículo', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $vehiculo = Vehiculo::factory()->create(['km_actual' => 1000]);

    $this->actingAs($usuario)
        ->postJson(route('ordenes.store'), [
            'taller_id' => $taller->id,
            'vehiculo_id' => $vehiculo->id,
            'km_ingreso' => 500,
            'motivo' => 'Service',
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'km_invalido');
});

it('no deja presupuestar sin un ítem con precio', function () {
    $usuario = User::factory()->create();
    $orden = OrdenTrabajo::factory()->create();

    $this->actingAs($usuario)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::Revision->value,
            'diagnostico' => 'Sin precio todavía',
            'version' => $orden->version,
        ])
        ->assertRedirect();

    $this->actingAs($usuario)
        ->postJson(route('ordenes.estado', $orden->fresh()), [
            'hacia' => EstadoOT::Presupuestado->value,
            'version' => $orden->fresh()->version,
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'estado_invalido');
});

it('agrega una operación y presupuesta la orden', function () {
    $usuario = User::factory()->create();
    $orden = OrdenTrabajo::factory()->create();

    $this->actingAs($usuario)
        ->post(route('ordenes.items.store', $orden), [
            'tipo' => TipoItem::ManoObra->value,
            'descripcion' => 'Cambio de correa',
            'cantidad' => '1',
            'precio_unitario' => '15000',
        ])
        ->assertRedirect();

    $this->actingAs($usuario)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::Revision->value,
            'diagnostico' => 'Correa agrietada',
            'version' => $orden->fresh()->version,
        ])
        ->assertRedirect();

    $this->actingAs($usuario)
        ->post(route('ordenes.estado', $orden), [
            'hacia' => EstadoOT::Presupuestado->value,
            'version' => $orden->fresh()->version,
        ])
        ->assertRedirect();

    expect($orden->fresh()->estado)->toBe(EstadoOT::Presupuestado)
        ->and($orden->fresh()->total_centavos)->toBe(1_500_000)
        ->and($orden->fresh()->presupuesto_vigente_hasta)->not->toBeNull();
});

it('oculta importes, presupuesto e imprimibles al mecánico', function () {
    $mecanico = User::factory()->mecanico()->create();
    $orden = OrdenTrabajo::factory()->create([
        'estado' => EstadoOT::Revision,
        'total_centavos' => 50_000,
        'presupuesto_vigente_hasta' => now()->addDays(7)->toDateString(),
        'aprobacion_quien' => 'Cliente',
    ]);

    $this->actingAs($mecanico)
        ->get(route('ordenes.index'))
        ->assertOk();

    $this->actingAs($mecanico)
        ->get(route('ordenes.create'))
        ->assertForbidden();

    $this->actingAs($mecanico)
        ->get(route('ordenes.show', $orden))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('orden.total', null)
            ->where('orden.puede_ver_importes', false)
            ->where('orden.presupuesto_vigente_hasta', null)
            ->where('orden.aprobacion_quien', null)
            ->where('rentabilidad', null)
            ->where('orden.destinos', [])
            ->has('orden.flujo', 5)
            ->where('orden.flujo.0.value', 'iniciado')
            ->where('orden.flujo.1.value', 'revision')
            ->where('orden.flujo.2.value', 'en_taller')
            ->where('orden.flujo.3.value', 'entregado')
            ->where('orden.flujo.4.value', 'cerrada'),
        );

    $this->actingAs($mecanico)
        ->get(route('ordenes.impresion', $orden))
        ->assertForbidden();

    $this->actingAs($mecanico)
        ->get(route('ordenes.presupuesto', $orden))
        ->assertForbidden();
});

it('muestra el historial del vehículo con el taller de cada orden', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create(['razon_social' => 'Taller Sur']);
    $vehiculo = Vehiculo::factory()->create();
    $orden = OrdenTrabajo::factory()->create([
        'taller_id' => $taller->id,
        'vehiculo_id' => $vehiculo->id,
        'motivo' => 'Alineación',
    ]);

    $this->actingAs($usuario)
        ->get(route('ordenes.historial', $vehiculo))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ordenes/historial')
            ->has('ordenes', 1)
            ->where('ordenes.0.numero', $orden->numero)
            ->where('ordenes.0.taller_nombre', 'Taller Sur'),
        );
});

it('devuelve el resumen JSON de órdenes del vehículo para la subtablita', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create(['razon_social' => 'Taller Norte']);
    $vehiculo = Vehiculo::factory()->create();
    $orden = OrdenTrabajo::factory()->create([
        'taller_id' => $taller->id,
        'vehiculo_id' => $vehiculo->id,
        'motivo' => 'Frenos',
    ]);

    $this->actingAs($usuario)
        ->getJson(route('ordenes.historial.resumen', $vehiculo))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('ordenes.0.numero', $orden->numero)
        ->assertJsonPath('ordenes.0.taller_nombre', 'Taller Norte')
        ->assertJsonPath('puede_crear', true)
        ->assertJsonPath('puede_ver_importes', true);
});

it('oculta el total del resumen al mecánico', function () {
    $mecanico = User::factory()->mecanico()->create();
    $vehiculo = Vehiculo::factory()->create();
    OrdenTrabajo::factory()->create([
        'vehiculo_id' => $vehiculo->id,
        'total_centavos' => 15000000,
    ]);

    $this->actingAs($mecanico)
        ->getJson(route('ordenes.historial.resumen', $vehiculo))
        ->assertOk()
        ->assertJsonPath('puede_crear', false)
        ->assertJsonPath('puede_ver_importes', false)
        ->assertJsonPath('ordenes.0.total', null);
});

it('quita una evidencia subida por error y la oculta del detalle', function () {
    $usuario = User::factory()->create();
    $orden = OrdenTrabajo::factory()->create(['estado' => EstadoOT::EnTaller]);
    $evidencia = EvidenciaOT::factory()->create(['orden_id' => $orden->id]);

    $this->actingAs($usuario)
        ->post(route('ordenes.evidencias.archivar', [
            'orden' => $orden,
            'evidencia' => $evidencia,
        ]))
        ->assertRedirect();

    expect($evidencia->fresh()->estaArchivado())->toBeTrue();

    $this->actingAs($usuario)
        ->get(route('ordenes.show', $orden))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('orden.evidencias', 0),
        );
});

it('no deja quitar evidencia de una OT cerrada', function () {
    $usuario = User::factory()->create();
    $orden = OrdenTrabajo::factory()->create(['estado' => EstadoOT::Cerrada]);
    $evidencia = EvidenciaOT::factory()->create(['orden_id' => $orden->id]);

    $this->actingAs($usuario)
        ->from(route('ordenes.show', $orden))
        ->post(route('ordenes.evidencias.archivar', [
            'orden' => $orden,
            'evidencia' => $evidencia,
        ]))
        ->assertRedirect(route('ordenes.show', $orden))
        ->assertSessionHasErrors('error');

    expect($evidencia->fresh()->estaArchivado())->toBeFalse();
});
