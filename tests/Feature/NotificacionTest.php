<?php

use App\Domain\Economia\EstadoComprobante;
use App\Domain\Economia\EstadoCuota;
use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Roles\Rol;
use App\Models\Comprobante;
use App\Models\Cuota;
use App\Models\Notificacion;
use App\Models\Taller;
use App\Models\User;
use App\Models\Vehiculo;
use Inertia\Testing\AssertableInertia as Assert;

it('avisa OT sin asignar al abrirla y no duplica el aviso', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $vehiculo = Vehiculo::factory()->create();

    $this->actingAs($usuario)
        ->post(route('ordenes.store'), [
            'taller_id' => $taller->id,
            'vehiculo_id' => $vehiculo->id,
            'km_ingreso' => $vehiculo->km_actual,
            'motivo' => 'Ruido en el motor',
        ])
        ->assertRedirect();

    expect(Notificacion::query()->where('tipo', TipoNotificacion::OtSinAsignar)->count())->toBe(2);

    $this->artisan('taller:chequear-cumplimiento')->assertSuccessful();

    expect(Notificacion::query()->where('tipo', TipoNotificacion::OtSinAsignar)->count())->toBe(2);
});

it('marca cuotas vencidas y avisa una sola vez', function () {
    $usuario = User::factory()->create();
    $cuota = Cuota::factory()->create([
        'fecha_vencimiento' => now()->subDay()->toDateString(),
        'estado' => EstadoCuota::Pendiente,
    ]);

    $this->actingAs($usuario)
        ->post(route('notificaciones.chequear'))
        ->assertOk()
        ->assertJsonPath('revisados', 1);

    expect($cuota->refresh()->estado)->toBe(EstadoCuota::Vencida)
        ->and(Notificacion::query()->where('tipo', TipoNotificacion::CuotaVencida)->count())->toBe(2);

    $this->actingAs($usuario)
        ->post(route('notificaciones.chequear'))
        ->assertOk();

    expect(Notificacion::query()->where('tipo', TipoNotificacion::CuotaVencida)->count())->toBe(2);
});

it('avisa un comprobante pendiente viejo', function () {
    $usuario = User::factory()->create();
    $comprobante = Comprobante::factory()->create([
        'estado' => EstadoComprobante::Pendiente,
        'emisor_razon' => 'Repuestos Pérez',
        'created_at' => now()->subDays(5),
    ]);

    $this->actingAs($usuario)
        ->post(route('notificaciones.chequear'))
        ->assertOk();

    expect(Notificacion::query()->where('tipo', TipoNotificacion::FacturaPendiente)->count())->toBe(2);
    expect($comprobante->emisor_razon)->toBe('Repuestos Pérez');
});

it('lista avisos, expone el enlace Ir y marca leída', function () {
    $usuario = User::factory()->create();
    $aviso = Notificacion::factory()->create([
        'mensaje' => 'La orden de Pérez no tiene mecánico.',
        'referencia_tipo' => 'orden',
        'referencia_id' => 7,
    ]);

    $this->actingAs($usuario)
        ->get(route('notificaciones.index', ['q' => 'Pérez']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notificaciones/index')
            ->has('listado', 1)
            ->where('listado.0.mensaje', 'La orden de Pérez no tiene mecánico.')
            ->where('listado.0.url', route('ordenes.show', 7, absolute: false)));

    $this->actingAs($usuario)
        ->postJson(route('notificaciones.leer', $aviso))
        ->assertOk();

    expect($aviso->refresh()->leida)->toBeTrue();
});

it('arma la url de un vencimiento con destacar', function () {
    $aviso = Notificacion::factory()->create([
        'tipo' => TipoNotificacion::VencimientoPendiente,
        'titulo' => TipoNotificacion::VencimientoPendiente->titulo(),
        'referencia_tipo' => 'vencimiento',
        'referencia_id' => 12,
    ]);

    expect($aviso->urlDestino())->toBe(route('vencimientos.index', [
        'pestania' => 'pendientes',
        'destacar' => 12,
    ], absolute: false));
});

it('oculta del listado las leídas con más de una semana', function () {
    $usuario = User::factory()->create();

    Notificacion::factory()->create([
        'mensaje' => 'Leída vieja',
        'leida' => true,
        'leida_en' => now()->subDays(8),
        'referencia_tipo' => 'orden',
        'referencia_id' => 1,
    ]);
    Notificacion::factory()->create([
        'mensaje' => 'Leída reciente',
        'leida' => true,
        'leida_en' => now()->subDays(2),
        'referencia_tipo' => 'orden',
        'referencia_id' => 2,
    ]);
    Notificacion::factory()->create([
        'mensaje' => 'Sin leer',
        'leida' => false,
        'referencia_tipo' => 'orden',
        'referencia_id' => 3,
    ]);

    $this->actingAs($usuario)
        ->get(route('notificaciones.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notificaciones/index')
            ->has('listado', 2)
            ->where('listado.0.mensaje', 'Sin leer')
            ->where('listado.1.mensaje', 'Leída reciente'));

    expect(Notificacion::query()->count())->toBe(3);
});

it('abre el stream SSE y deja al mecánico ver avisos', function () {
    $mecanico = User::factory()->mecanico()->create();

    $this->actingAs($mecanico)
        ->get(route('notificaciones.stream'))
        ->assertOk()
        ->assertHeader('content-type', 'text/event-stream; charset=UTF-8');

    $this->actingAs($mecanico)
        ->get(route('notificaciones.index'))
        ->assertOk();
});

it('oculta avisos contables al mecánico aunque el rol_destino esté mal', function () {
    $mecanico = User::factory()->mecanico()->create();

    Notificacion::factory()->create([
        'tipo' => TipoNotificacion::CobroPendiente,
        'titulo' => TipoNotificacion::CobroPendiente->titulo(),
        'mensaje' => 'OT lista para cobrar',
        'rol_destino' => Rol::Mecanico->value,
        'referencia_tipo' => 'orden',
        'referencia_id' => 1,
    ]);
    Notificacion::factory()->create([
        'tipo' => TipoNotificacion::CuotaVencida,
        'titulo' => TipoNotificacion::CuotaVencida->titulo(),
        'mensaje' => 'Cuota vencida',
        'rol_destino' => Rol::Mecanico->value,
        'referencia_tipo' => 'cuota',
        'referencia_id' => 2,
    ]);
    Notificacion::factory()->create([
        'tipo' => TipoNotificacion::VencimientoPendiente,
        'titulo' => TipoNotificacion::VencimientoPendiente->titulo(),
        'mensaje' => 'Vencimiento pendiente',
        'rol_destino' => Rol::Mecanico->value,
        'referencia_tipo' => 'vencimiento',
        'referencia_id' => 3,
    ]);
    Notificacion::factory()->create([
        'tipo' => TipoNotificacion::OtEnTrabajo,
        'titulo' => TipoNotificacion::OtEnTrabajo->titulo(),
        'mensaje' => 'Ya están trabajando',
        'rol_destino' => Rol::Mecanico->value,
        'referencia_tipo' => 'orden',
        'referencia_id' => 4,
    ]);

    $this->actingAs($mecanico)
        ->get(route('notificaciones.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notificaciones/index')
            ->has('listado', 1)
            ->where('listado.0.tipo', TipoNotificacion::OtEnTrabajo->value));

    $this->actingAs($mecanico)
        ->getJson(route('notificaciones.contador'))
        ->assertOk()
        ->assertJsonPath('no_leidas', 1);
});

it('muestra contables a administración y no los operativos de OT', function () {
    $administ = User::factory()->administracion()->create();

    Notificacion::factory()->create([
        'tipo' => TipoNotificacion::CobroPendiente,
        'titulo' => TipoNotificacion::CobroPendiente->titulo(),
        'mensaje' => 'Cobrar OT',
        'rol_destino' => Rol::Administracion->value,
        'referencia_tipo' => 'orden',
        'referencia_id' => 10,
    ]);
    Notificacion::factory()->create([
        'tipo' => TipoNotificacion::OtCambioEstado,
        'titulo' => TipoNotificacion::OtCambioEstado->titulo(),
        'mensaje' => 'Cambio de estado',
        'rol_destino' => Rol::Administracion->value,
        'referencia_tipo' => 'orden',
        'referencia_id' => 11,
    ]);
    Notificacion::factory()->create([
        'tipo' => TipoNotificacion::OtEnTrabajo,
        'titulo' => TipoNotificacion::OtEnTrabajo->titulo(),
        'mensaje' => 'En trabajo',
        'rol_destino' => Rol::Administracion->value,
        'referencia_tipo' => 'orden',
        'referencia_id' => 12,
    ]);

    $this->actingAs($administ)
        ->get(route('notificaciones.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notificaciones/index')
            ->has('listado', 1)
            ->where('listado.0.tipo', TipoNotificacion::CobroPendiente->value));
});

it('muestra OT sin asignar al jefe y no los avisos contables', function () {
    $jefe = User::factory()->jefeTaller()->create();

    Notificacion::factory()->create([
        'tipo' => TipoNotificacion::OtSinAsignar,
        'titulo' => TipoNotificacion::OtSinAsignar->titulo(),
        'mensaje' => 'Sin mecánico',
        'rol_destino' => Rol::JefeTaller->value,
        'referencia_tipo' => 'orden',
        'referencia_id' => 20,
    ]);
    Notificacion::factory()->create([
        'tipo' => TipoNotificacion::CuotaVencida,
        'titulo' => TipoNotificacion::CuotaVencida->titulo(),
        'mensaje' => 'Cuota',
        'rol_destino' => Rol::JefeTaller->value,
        'referencia_tipo' => 'cuota',
        'referencia_id' => 21,
    ]);
    Notificacion::factory()->create([
        'tipo' => TipoNotificacion::OtCambioEstado,
        'titulo' => TipoNotificacion::OtCambioEstado->titulo(),
        'mensaje' => 'Pasó a en taller',
        'rol_destino' => Rol::JefeTaller->value,
        'referencia_tipo' => 'orden',
        'referencia_id' => 22,
    ]);

    $tipos = Notificacion::query()
        ->visiblesPara($jefe)
        ->pluck('tipo')
        ->map(fn ($tipo) => $tipo instanceof TipoNotificacion ? $tipo->value : $tipo)
        ->all();

    expect($tipos)->toHaveCount(2)
        ->and($tipos)->toContain(TipoNotificacion::OtSinAsignar->value)
        ->and($tipos)->toContain(TipoNotificacion::OtCambioEstado->value)
        ->and($tipos)->not->toContain(TipoNotificacion::CuotaVencida->value);

    $this->actingAs($jefe)
        ->get(route('notificaciones.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notificaciones/index')
            ->has('listado', 2));
});
