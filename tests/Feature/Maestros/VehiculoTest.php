<?php

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\TipoDocumento;
use App\Domain\Fiscal\TipoPersona;
use App\Models\Cliente;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('rechaza una patente duplicada con 409', function () {
    $usuario = User::factory()->create();
    $vehiculo = Vehiculo::factory()->create(['patente' => 'ABC123']);

    $this->actingAs($usuario)
        ->postJson(route('vehiculos.store'), [
            'patente' => 'abc-123',
            'marca' => 'Ford',
            'modelo' => 'Ka',
            'km_actual' => 10,
            'cliente_id' => $vehiculo->cliente_id,
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'patente_duplicada');
});

it('no deja bajar el kilometraje', function () {
    $usuario = User::factory()->create();
    $vehiculo = Vehiculo::factory()->create(['km_actual' => 1000]);

    $this->actingAs($usuario)
        ->putJson(route('vehiculos.update', $vehiculo), [
            'patente' => $vehiculo->patente,
            'marca' => $vehiculo->marca,
            'modelo' => $vehiculo->modelo,
            'km_actual' => 500,
            'cliente_id' => $vehiculo->cliente_id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'km_invalido');
});

it('busca vehículos por patente y por dueño', function () {
    $usuario = User::factory()->create();
    $cliente = Cliente::factory()->create(['nombre' => 'Carlos Pérez']);
    Vehiculo::factory()->create([
        'patente' => 'AB123CD',
        'marca' => 'Toyota',
        'modelo' => 'Etios',
        'cliente_id' => $cliente->id,
    ]);

    $this->actingAs($usuario)
        ->getJson(route('buscar', ['recurso' => 'vehiculos', 'q' => 'perez']))
        ->assertOk()
        ->assertJsonCount(1, 'resultados')
        ->assertJsonPath('resultados.0.etiqueta', 'AB123CD');
});

it('deja al mecánico ver vehículos pero no crearlos', function () {
    $mecanico = User::factory()->mecanico()->create();
    $cliente = Cliente::factory()->create();

    $this->actingAs($mecanico)
        ->get(route('vehiculos.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('vehiculos/index')
            ->where('puedeCrearOt', false)
            ->where('puedeVerImportes', false));

    $this->actingAs($mecanico)
        ->post(route('vehiculos.store'), [
            'patente' => 'AAA111',
            'marca' => 'VW',
            'modelo' => 'Gol',
            'km_actual' => 1,
            'cliente_id' => $cliente->id,
        ])
        ->assertForbidden();
});

it('guarda una foto delantera como portada', function () {
    Storage::fake('public');
    $usuario = User::factory()->create();
    $vehiculo = Vehiculo::factory()->create();

    $this->actingAs($usuario)
        ->post(route('vehiculos.fotos.store', $vehiculo), [
            'vista' => 'delantera',
            'fotos' => [UploadedFile::fake()->create('frente.jpg', 120, 'image/jpeg')],
        ])
        ->assertRedirect();

    expect($vehiculo->fresh()?->portada)->not->toBeNull();
});

it('permite a recepción dar de alta un vehículo', function () {
    $usuario = User::factory()->recepcion()->create();
    $cliente = Cliente::factory()->create();

    $this->actingAs($usuario)
        ->post(route('vehiculos.store'), [
            'patente' => 'XYZ987',
            'marca' => 'Fiat',
            'modelo' => 'Cronos',
            'km_actual' => 20,
            'cliente_id' => $cliente->id,
            'tipo_doc' => TipoDocumento::Dni->value,
            'cond_iva' => CondicionIva::ConsumidorFinal->value,
            'tipo_persona' => TipoPersona::Fisica->value,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('vehiculos', ['patente' => 'XYZ987']);
});
