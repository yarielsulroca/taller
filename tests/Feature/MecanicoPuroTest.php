<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('redirige al mecánico puro a órdenes después del login', function () {
    $usuario = User::factory()->mecanico()->create();

    $response = $this->post(route('login.store'), [
        'email' => $usuario->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('ordenes.index'));
});

it('forbids dashboard access for a mechanic-only user', function () {
    $usuario = User::factory()->mecanico()->create();

    $this->actingAs($usuario)
        ->get(route('dashboard'))
        ->assertForbidden();
});

it('lets a mechanic-only user open órdenes and vehículos', function () {
    $usuario = User::factory()->mecanico()->create();

    $this->actingAs($usuario)
        ->get(route('ordenes.index'))
        ->assertOk();

    $this->actingAs($usuario)
        ->get(route('vehiculos.index'))
        ->assertOk();
});

it('denies amount visibility through the policy', function () {
    $mecanico = User::factory()->mecanico()->create();
    $admin = User::factory()->create();

    expect($mecanico->can('ver-importes'))->toBeFalse()
        ->and($mecanico->can('acceder-contabilidad'))->toBeFalse()
        ->and($admin->can('ver-importes'))->toBeTrue()
        ->and($admin->can('acceder-contabilidad'))->toBeTrue();
});

it('shares esSoloMecanico on the órdenes page', function () {
    $usuario = User::factory()->mecanico()->create();

    $this->actingAs($usuario)
        ->get(route('ordenes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ordenes/index')
            ->where('esSoloMecanico', true)
            ->where('puedeVerImportes', false)
            ->where('roles', ['mecanico']),
        );
});
