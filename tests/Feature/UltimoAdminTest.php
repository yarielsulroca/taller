<?php

use App\Domain\Personal\PeriodicidadPago;
use App\Domain\Personal\TipoRemuneracion;
use App\Domain\Roles\Rol;
use App\Models\Trabajador;
use App\Models\User;

it('no deja quitarle el rol al último admin', function () {
    $admin = User::factory()->create(['email' => 'unico@taller.com.ar']);
    $trabajador = Trabajador::factory()->create(['nombre' => $admin->name]);
    $admin->forceFill(['trabajador_id' => $trabajador->id])->save();

    expect(User::query()->get()->filter(fn (User $u) => $u->puede(Rol::Admin))->count())->toBe(1);

    $this->actingAs($admin)
        ->putJson(route('admin.trabajadores.update', $trabajador), [
            'nombre' => $trabajador->nombre,
            'tipo_remuneracion' => TipoRemuneracion::Sueldo->value,
            'periodicidad_pago' => PeriodicidadPago::Mensual->value,
            'monto_periodo' => '800000.00',
            'puede_entrar' => true,
            'email' => $admin->email,
            'roles' => [Rol::Mecanico->value],
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'ultimo_admin');

    expect($admin->refresh()->puede(Rol::Admin))->toBeTrue();
});

it('no deja archivar al trabajador del último admin', function () {
    $admin = User::factory()->create();
    $trabajador = Trabajador::factory()->create(['nombre' => $admin->name]);
    $admin->forceFill(['trabajador_id' => $trabajador->id])->save();

    $this->actingAs($admin)
        ->postJson(route('admin.trabajadores.archivar', $trabajador))
        ->assertStatus(409)
        ->assertJsonPath('code', 'ultimo_admin');

    expect($trabajador->refresh()->estaArchivado())->toBeFalse()
        ->and($admin->refresh()->puede(Rol::Admin))->toBeTrue();
});

it('sí deja degradar a un admin si queda otro', function () {
    $admin = User::factory()->create(['email' => 'primero@taller.com.ar']);
    $otro = User::factory()->create(['email' => 'segundo@taller.com.ar']);
    $trabajador = Trabajador::factory()->create(['nombre' => $admin->name]);
    $admin->forceFill(['trabajador_id' => $trabajador->id])->save();

    $this->actingAs($otro)
        ->put(route('admin.trabajadores.update', $trabajador), [
            'nombre' => $trabajador->nombre,
            'tipo_remuneracion' => TipoRemuneracion::Sueldo->value,
            'periodicidad_pago' => PeriodicidadPago::Mensual->value,
            'monto_periodo' => '800000.00',
            'puede_entrar' => true,
            'email' => $admin->email,
            'roles' => [Rol::Administracion->value],
        ])
        ->assertRedirect(route('admin.trabajadores'));

    expect($admin->refresh()->puede(Rol::Admin))->toBeFalse()
        ->and($admin->puede(Rol::Administracion))->toBeTrue()
        ->and($otro->puede(Rol::Admin))->toBeTrue();
});
