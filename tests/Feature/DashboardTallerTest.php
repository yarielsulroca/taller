<?php

use App\Models\Taller;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the taller dashboard', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('esSoloMecanico', false)
            ->where('puedeVerImportes', true)
            ->where('roles', ['admin'])
            ->where('tallerElegido', null)
            ->has('talleres', 0),
        );
});

it('keeps the selected taller in the query string', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();

    $this->actingAs($usuario)
        ->get(route('finanzas.index', ['taller' => $taller->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('finanzas/index')
            ->where('tallerElegido', $taller->id),
        );
});
