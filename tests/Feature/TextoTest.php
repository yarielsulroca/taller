<?php

use App\Models\Glosario;
use App\Models\User;

it('sugiere términos del glosario por prefijo y frecuencia', function () {
    $usuario = User::factory()->create();
    Glosario::factory()->create(['termino' => 'correa', 'clave' => 'correa', 'usos' => 9]);
    Glosario::factory()->create(['termino' => 'corte', 'clave' => 'corte', 'usos' => 2]);
    Glosario::factory()->create(['termino' => 'filtro', 'clave' => 'filtro', 'usos' => 5]);

    $this->actingAs($usuario)
        ->get(route('texto.sugerencias', ['q' => 'cor']))
        ->assertOk()
        ->assertJsonPath('sugerencias.0.termino', 'correa')
        ->assertJsonPath('sugerencias.1.termino', 'corte');
});

it('sugiere correcciones y nunca reescribe el texto', function () {
    $usuario = User::factory()->create();
    Glosario::factory()->create(['termino' => 'correa', 'clave' => 'correa', 'usos' => 4]);

    $this->actingAs($usuario)
        ->postJson(route('texto.corregir'), ['texto' => 'cambio de corea'])
        ->assertOk()
        ->assertJsonPath('correcciones.0.palabra', 'corea')
        ->assertJsonPath('correcciones.0.sugerencias.0', 'correa');
});

it('aprende palabras nuevas al registrar', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->postJson(route('texto.registrar'), ['texto' => 'homocinética nueva'])
        ->assertOk();

    $this->assertDatabaseHas('glosario', ['clave' => 'homocinetica']);
});

it('deja al mecánico usar el asistente de texto', function () {
    $usuario = User::factory()->mecanico()->create();
    Glosario::factory()->create(['termino' => 'frenos', 'clave' => 'frenos']);

    $this->actingAs($usuario)
        ->get(route('texto.sugerencias', ['q' => 'fre']))
        ->assertOk()
        ->assertJsonPath('sugerencias.0.termino', 'frenos');
});
