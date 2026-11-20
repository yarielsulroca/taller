<?php

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\TipoDocumento;
use App\Domain\Fiscal\TipoPersona;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('busca clientes por nombre sin acentos y por empresa', function () {
    $usuario = User::factory()->create();
    $empresa = Empresa::factory()->create(['razon_social' => 'Acme S.A.']);
    Cliente::factory()->create([
        'nombre' => 'Juan Pérez',
        'empresa_id' => $empresa->id,
    ]);
    Cliente::factory()->create(['nombre' => 'Ana Gómez']);

    $this->actingAs($usuario)
        ->get(route('clientes.index', ['q' => 'perez']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('clientes/index')
            ->has('clientes.data', 1)
            ->where('clientes.data.0.nombre', 'Juan Pérez'),
        );

    $this->actingAs($usuario)
        ->get(route('clientes.index', ['q' => 'acme']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('clientes.data', 1),
        );
});

it('asocia un cliente a una empresa', function () {
    $usuario = User::factory()->create();
    $empresa = Empresa::factory()->create();

    $this->actingAs($usuario)
        ->post(route('clientes.store'), [
            'nombre' => 'María López',
            'tipo_doc' => TipoDocumento::Dni->value,
            'nro_doc' => '30111222',
            'cond_iva' => CondicionIva::ConsumidorFinal->value,
            'tipo_persona' => TipoPersona::Fisica->value,
            'empresa_id' => $empresa->id,
        ])
        ->assertRedirect(route('clientes.index'));

    $this->assertDatabaseHas('clientes', [
        'nombre' => 'María López',
        'empresa_id' => $empresa->id,
    ]);
});

it('impide que un mecánico puro abra clientes', function () {
    $usuario = User::factory()->mecanico()->create();

    $this->actingAs($usuario)
        ->get(route('clientes.index'))
        ->assertForbidden();
});
