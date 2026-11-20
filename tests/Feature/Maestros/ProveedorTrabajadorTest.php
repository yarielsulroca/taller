<?php

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\TipoPersona;
use App\Domain\Personal\PeriodicidadPago;
use App\Domain\Personal\TipoRemuneracion;
use App\Domain\Proveedores\CondicionPago;
use App\Domain\Roles\Rol;
use App\Models\Proveedor;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('rechaza un CUIT de proveedor duplicado', function () {
    $usuario = User::factory()->create();
    $proveedor = Proveedor::factory()->create();

    $this->actingAs($usuario)
        ->postJson(route('proveedores.store'), [
            'razon_social' => 'Repuestos Sur',
            'cuit' => $proveedor->cuit,
            'tipo_persona' => TipoPersona::Juridica->value,
            'cond_pago' => CondicionPago::Contado->value,
            'cond_iva' => CondicionIva::ResponsableInscripto->value,
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'cuit_duplicado');
});

it('busca proveedores por razón social', function () {
    $usuario = User::factory()->create();
    Proveedor::factory()->create(['razon_social' => 'Repuestos Pérez']);

    $this->actingAs($usuario)
        ->get(route('proveedores.index', ['q' => 'perez']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('proveedores.data', 1),
        );
});

it('crea un trabajador con sueldo y acceso', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->post(route('admin.trabajadores.store'), [
            'nombre' => 'Luis Mecánico',
            'tipo_remuneracion' => TipoRemuneracion::Sueldo->value,
            'periodicidad_pago' => PeriodicidadPago::Mensual->value,
            'monto_periodo' => '800000.00',
            'puede_entrar' => '1',
            'email' => 'luis@taller.com.ar',
            'password' => 'secret123',
            'roles' => [Rol::Mecanico->value],
        ])
        ->assertRedirect(route('admin.trabajadores'));

    $this->assertDatabaseHas('trabajadores', ['nombre' => 'Luis Mecánico']);
    $this->assertDatabaseHas('users', [
        'email' => 'luis@taller.com.ar',
    ]);
});

it('impide que administración cree trabajadores', function () {
    $usuario = User::factory()->administracion()->create();

    $this->actingAs($usuario)
        ->get(route('admin.trabajadores'))
        ->assertOk();

    $this->actingAs($usuario)
        ->post(route('admin.trabajadores.store'), [
            'nombre' => 'No debe',
            'tipo_remuneracion' => TipoRemuneracion::Sueldo->value,
            'periodicidad_pago' => PeriodicidadPago::Mensual->value,
            'monto_periodo' => '1.00',
        ])
        ->assertForbidden();
});
