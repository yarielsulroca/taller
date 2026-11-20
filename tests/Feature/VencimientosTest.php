<?php

use App\Domain\Economia\NaturalezaMovimiento;
use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Personal\PeriodicidadPago;
use App\Domain\Vencimientos\EstadoVencimiento;
use App\Domain\Vencimientos\OrigenVencimiento;
use App\Models\GastoFijo;
use App\Models\Movimiento;
use App\Models\Notificacion;
use App\Models\Taller;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vencimiento;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

it('da de alta un gasto fijo del taller elegido y lo lista en su pestaña', function () {
    $usuario = User::factory()->administracion()->create();
    $taller = Taller::factory()->create();

    $this->actingAs($usuario)
        ->post(route('vencimientos.gastos-fijos.store'), [
            'taller_id' => $taller->id,
            'concepto' => 'Luz EDESUR',
            'monto_estimado' => '45000.00',
            'periodicidad' => 'mensual',
            'dia_vencimiento' => 10,
            'inicio' => now()->startOfMonth()->toDateString(),
            'dias_aviso' => 5,
        ])
        ->assertRedirect(route('vencimientos.index', ['pestania' => 'gastos', 'taller' => $taller->id]));

    expect(GastoFijo::query()->where('taller_id', $taller->id)->where('concepto', 'Luz EDESUR')->exists())->toBeTrue();

    $this->actingAs($usuario)
        ->get(route('vencimientos.index', ['pestania' => 'gastos', 'q' => 'edesur']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('vencimientos/index')
            ->has('gastosFijos', 1)
            ->where('gastosFijos.0.concepto', 'Luz EDESUR')
            ->where('gastosFijos.0.taller_nombre', $taller->razon_social));
});

it('genera el vencimiento del gasto fijo en la ventana de aviso, lo avisa y no lo duplica', function () {
    Carbon::setTestNow('2026-03-06 10:00:00');

    $taller = Taller::factory()->create();
    GastoFijo::factory()->create([
        'taller_id' => $taller->id,
        'concepto' => 'Alquiler',
        'dia_vencimiento' => 10,
        'dias_aviso' => 5,
        'inicio' => '2026-01-01',
    ]);

    $this->artisan('taller:chequear-cumplimiento')->assertSuccessful();

    $vencimiento = Vencimiento::query()->firstOrFail();

    expect(Vencimiento::query()->count())->toBe(1)
        ->and($vencimiento->taller_id)->toBe($taller->id)
        ->and($vencimiento->fecha_vencimiento->toDateString())->toBe('2026-03-10')
        ->and($vencimiento->estado)->toBe(EstadoVencimiento::Pendiente)
        ->and(Notificacion::query()->where('tipo', TipoNotificacion::VencimientoPendiente)->where('severidad', 'aviso')->count())->toBe(2);

    // Segunda pasada: no duplica el vencimiento pero re-lanza el aviso dejando leído el anterior.
    $this->artisan('taller:chequear-cumplimiento')->assertSuccessful();

    expect(Vencimiento::query()->count())->toBe(1)
        ->and(Notificacion::query()->where('tipo', TipoNotificacion::VencimientoPendiente)->count())->toBe(4)
        ->and(Notificacion::query()->where('tipo', TipoNotificacion::VencimientoPendiente)->where('leida', false)->count())->toBe(2);

    // Desde el día del vencimiento el aviso pasa a crítico.
    Carbon::setTestNow('2026-03-10 09:00:00');
    $this->artisan('taller:chequear-cumplimiento')->assertSuccessful();

    expect(Notificacion::query()->where('tipo', TipoNotificacion::VencimientoPendiente)->where('leida', false)->where('severidad', 'urgente')->count())->toBe(2);

    Carbon::setTestNow();
});

it('no genera vencimientos de más de siete días atrás', function () {
    Carbon::setTestNow('2026-03-20 10:00:00');

    GastoFijo::factory()->create([
        'dia_vencimiento' => 10,
        'dias_aviso' => 5,
        'inicio' => '2026-01-01',
    ]);

    $this->artisan('taller:chequear-cumplimiento')->assertSuccessful();

    expect(Vencimiento::query()->count())->toBe(0);

    Carbon::setTestNow();
});

it('genera el sueldo al cierre del período y lo da por pagado si ya se liquidó', function () {
    Carbon::setTestNow('2026-03-31 18:00:00');

    $admin = User::factory()->create();
    $taller = Taller::factory()->create();
    $liquidado = Trabajador::factory()->create(['nombre' => 'Ana Gómez', 'periodicidad_pago' => PeriodicidadPago::Mensual]);
    $pendiente = Trabajador::factory()->create(['nombre' => 'Luis Paz', 'periodicidad_pago' => PeriodicidadPago::Mensual]);
    Trabajador::factory()->jornal()->create(['nombre' => 'Por jornal', 'periodicidad_pago' => PeriodicidadPago::PorJornal]);

    $this->actingAs($admin)
        ->post(route('pagos.store'), [
            'taller_id' => $taller->id,
            'trabajador_id' => $liquidado->id,
            'tipo' => 'liquidacion',
            'fecha' => '2026-03-30',
            'monto' => '900000.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect();

    $this->artisan('taller:chequear-cumplimiento')->assertSuccessful();

    $deAna = Vencimiento::query()->where('trabajador_id', $liquidado->id)->firstOrFail();
    $deLuis = Vencimiento::query()->where('trabajador_id', $pendiente->id)->firstOrFail();

    expect(Vencimiento::query()->where('origen', OrigenVencimiento::Sueldo)->count())->toBe(2)
        ->and($deAna->estado)->toBe(EstadoVencimiento::Pagado)
        ->and($deAna->movimiento_id)->not->toBeNull()
        ->and($deAna->taller_id)->toBe($taller->id)
        ->and($deLuis->estado)->toBe(EstadoVencimiento::Pendiente)
        ->and($deLuis->fecha_vencimiento->toDateString())->toBe('2026-03-31')
        ->and($deLuis->periodo_desde?->toDateString())->toBe('2026-03-01');

    $this->actingAs($admin)
        ->get(route('vencimientos.index', ['q' => 'luis']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('vencimientos/index')
            ->has('pendientes', 1)
            ->where('pendientes.0.trabajador', 'Luis Paz'));

    Carbon::setTestNow();
});

it('paga un vencimiento de gasto como gasto operativo del taller y apaga los avisos', function () {
    $admin = User::factory()->create();
    $vencimiento = Vencimiento::factory()->vencido()->create(['concepto' => 'Alquiler']);
    Notificacion::factory()->create([
        'tipo' => TipoNotificacion::VencimientoPendiente,
        'referencia_tipo' => 'vencimiento',
        'referencia_id' => $vencimiento->id,
        'leida' => false,
    ]);

    $this->actingAs($admin)
        ->post(route('vencimientos.pagar', $vencimiento), [
            'monto' => '360000.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect(route('vencimientos.index'));

    $vencimiento->refresh();
    $movimiento = Movimiento::query()->findOrFail($vencimiento->movimiento_id);

    expect($vencimiento->estado)->toBe(EstadoVencimiento::Pagado)
        ->and($movimiento->naturaleza)->toBe(NaturalezaMovimiento::GastoOperativo)
        ->and($movimiento->taller_id)->toBe($vencimiento->taller_id)
        ->and($movimiento->monto_centavos)->toBe(360_000_00)
        ->and(Notificacion::query()->where('referencia_id', $vencimiento->id)->where('leida', false)->count())->toBe(0);
});

it('liquida un sueldo desde el vencimiento descontando adelantos', function () {
    $admin = User::factory()->create();
    $vencimiento = Vencimiento::factory()->sueldo()->create();
    $trabajador = $vencimiento->trabajador;

    $this->actingAs($admin)
        ->post(route('pagos.store'), [
            'taller_id' => $vencimiento->taller_id,
            'trabajador_id' => $trabajador?->id,
            'tipo' => 'adelanto',
            'fecha' => now()->toDateString(),
            'monto' => '100000.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post(route('vencimientos.pagar', $vencimiento), [
            'monto' => '900000.00',
            'medio' => 'efectivo',
        ])
        ->assertRedirect();

    $liquidacion = Movimiento::query()->findOrFail($vencimiento->refresh()->movimiento_id);

    expect($liquidacion->monto_centavos)->toBe(800_000_00)
        ->and($liquidacion->naturaleza)->toBe(NaturalezaMovimiento::PagoTrabajador)
        ->and(Movimiento::query()->where('es_adelanto', true)->value('descontado_en_id'))->toBe($liquidacion->id);
});

it('omite con motivo y no deja resolver dos veces', function () {
    $admin = User::factory()->create();
    $vencimiento = Vencimiento::factory()->create();

    $this->actingAs($admin)
        ->postJson(route('vencimientos.omitir', $vencimiento), [])
        ->assertStatus(422);

    $this->actingAs($admin)
        ->post(route('vencimientos.omitir', $vencimiento), ['motivo' => 'Ya lo pagó el dueño.'])
        ->assertRedirect();

    expect($vencimiento->refresh()->estado)->toBe(EstadoVencimiento::Omitido)
        ->and($vencimiento->motivo_omision)->toBe('Ya lo pagó el dueño.');

    $this->actingAs($admin)
        ->postJson(route('vencimientos.pagar', $vencimiento), ['monto' => '1.00', 'medio' => 'efectivo'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'estado_invalido');
});

it('consolida en Todos y filtra por taller', function () {
    $admin = User::factory()->create();
    $tallerA = Taller::factory()->create();
    $tallerB = Taller::factory()->create();
    Vencimiento::factory()->create(['taller_id' => $tallerA->id, 'concepto' => 'Luz']);
    Vencimiento::factory()->create(['taller_id' => $tallerB->id, 'concepto' => 'Gas']);

    $this->actingAs($admin)
        ->get(route('vencimientos.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('pendientes', 2));

    $this->actingAs($admin)
        ->get(route('vencimientos.index', ['taller' => $tallerB->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('pendientes', 1)
            ->where('pendientes.0.concepto', 'Gas'));

    $this->actingAs($admin)
        ->get(route('finanzas.index', ['taller' => $tallerA->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('pendientes.vencimientos_pendientes', 1));
});

it('la recepción ve los vencimientos pero no los resuelve ni crea gastos fijos', function () {
    $recepcion = User::factory()->recepcion()->create();
    $vencimiento = Vencimiento::factory()->create();

    $this->actingAs($recepcion)
        ->get(route('vencimientos.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('puedeResolver', false));

    $this->actingAs($recepcion)
        ->post(route('vencimientos.omitir', $vencimiento), ['motivo' => 'x'])
        ->assertForbidden();

    $this->actingAs($recepcion)
        ->post(route('vencimientos.gastos-fijos.store'), [
            'taller_id' => $vencimiento->taller_id,
            'concepto' => 'Agua',
            'monto_estimado' => '10.00',
            'periodicidad' => 'mensual',
            'dia_vencimiento' => 1,
            'inicio' => now()->toDateString(),
        ])
        ->assertForbidden();
});
