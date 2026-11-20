<?php

use App\Models\Taller;
use App\Models\User;

it('redirects guests away from the search endpoint', function () {
    $this->get(route('buscar', ['recurso' => 'clientes', 'q' => 'pe']))
        ->assertRedirect(route('login'));
});

it('lista activos al abrir la búsqueda sin tipear (tablet)', function () {
    $usuario = User::factory()->create();
    Taller::factory()->create(['razon_social' => 'Taller Norte']);

    $this->actingAs($usuario)
        ->getJson(route('buscar', ['recurso' => 'talleres', 'q' => '']))
        ->assertOk()
        ->assertJsonPath('recurso', 'talleres')
        ->assertJsonPath('resultados.0.etiqueta', 'Taller Norte');
});

it('filtra con una letra o más', function () {
    $usuario = User::factory()->create();
    Taller::factory()->create(['razon_social' => 'Taller Sur']);

    $this->actingAs($usuario)
        ->getJson(route('buscar', ['recurso' => 'talleres', 'q' => 's']))
        ->assertOk()
        ->assertJsonPath('resultados.0.etiqueta', 'Taller Sur');
});

it('returns an empty list when there are no masters yet', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->getJson(route('buscar', ['recurso' => 'talleres', 'q' => 'pe']))
        ->assertOk()
        ->assertJson([
            'recurso' => 'talleres',
            'resultados' => [],
        ]);
});

it('returns 404 for an unknown search resource', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->getJson(route('buscar', ['recurso' => 'no-existe', 'q' => 'pe']))
        ->assertNotFound();
});
