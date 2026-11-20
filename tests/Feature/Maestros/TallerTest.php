<?php

use App\Domain\Fiscal\CondicionIva;
use App\Models\Taller;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('crea un taller y lo comparte en el selector', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->post(route('admin.talleres.store'), [
            'razon_social' => 'Taller Norte',
            'cuit' => '20123456786',
            'cond_iva' => CondicionIva::Monotributo->value,
            'domicilio' => 'San Martín 100',
        ])
        ->assertRedirect(route('admin.talleres'));

    $this->assertDatabaseHas('talleres', [
        'razon_social' => 'Taller Norte',
        'cuit' => '20123456786',
    ]);

    $this->actingAs($usuario)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('talleres', 1)
            ->where('talleres.0.razon_social', 'Taller Norte'),
        );
});

it('rechaza un CUIT de taller duplicado con 409', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();

    $this->actingAs($usuario)
        ->postJson(route('admin.talleres.store'), [
            'razon_social' => 'Otro taller',
            'cuit' => $taller->cuit,
            'cond_iva' => CondicionIva::Monotributo->value,
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'cuit_duplicado');
});

it('busca talleres por nombre sin acentos', function () {
    $usuario = User::factory()->create();
    Taller::factory()->create(['razon_social' => 'Pérez Motors']);
    Taller::factory()->create(['razon_social' => 'Otro']);

    $this->actingAs($usuario)
        ->get(route('admin.talleres', ['q' => 'perez']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/talleres/index')
            ->has('listado.data', 1)
            ->where('listado.data.0.razon_social', 'Pérez Motors'),
        );

    $this->actingAs($usuario)
        ->getJson(route('buscar', ['recurso' => 'talleres', 'q' => 'perez']))
        ->assertOk()
        ->assertJsonCount(1, 'resultados')
        ->assertJsonPath('resultados.0.etiqueta', 'Pérez Motors');
});

it('archiva el taller sin borrarlo', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();

    $this->actingAs($usuario)
        ->post(route('admin.talleres.archivar', $taller))
        ->assertRedirect(route('admin.talleres'));

    expect($taller->fresh()?->archived_at)->not->toBeNull()
        ->and(Taller::query()->activos()->count())->toBe(0);
});

it('guarda el logo del taller y lo expone en la ficha', function () {
    Storage::fake('public');
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    // PNG 1x1 válido sin depender de la extensión GD.
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
    $rutaTemporal = tempnam(sys_get_temp_dir(), 'logo');
    file_put_contents($rutaTemporal, $png);
    $logo = new UploadedFile($rutaTemporal, 'logo.png', 'image/png', null, true);

    $this->actingAs($usuario)
        ->post(route('admin.talleres.update', $taller), [
            'razon_social' => $taller->razon_social,
            'cuit' => $taller->cuit,
            'cond_iva' => $taller->cond_iva->value,
            'logo' => $logo,
            '_method' => 'PUT',
        ])
        ->assertRedirect(route('admin.talleres'));

    $taller->refresh();

    expect($taller->logo_path)->not->toBeNull()
        ->and(Storage::disk('public')->exists((string) $taller->logo_path))->toBeTrue()
        ->and($taller->logoUrl())->not->toBeNull();

    $this->actingAs($usuario)
        ->get(route('admin.talleres.editar', $taller))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/talleres/formulario')
            ->where('taller.logo_url', $taller->logoUrl()),
        );
});
