<?php

use App\Domain\Economia\TipoComprobante;
use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\ConsultarPadron;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\OrdenTrabajo;
use App\Models\Proveedor;
use App\Models\PuntoVenta;
use App\Models\Taller;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PadronFalso;

it('rechaza una factura A de un taller monotributo sin autocorrigir', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();

    $this->actingAs($usuario)
        ->postJson(route('facturacion.store'), [
            ...comprobantePayload($taller),
            'tipo' => TipoComprobante::FacturaA->value,
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'tipo_comprobante_invalido');

    expect(Comprobante::query()->count())->toBe(0);
});

it('acepta una factura C de un taller monotributo', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();

    $this->actingAs($usuario)
        ->post(route('facturacion.store'), comprobantePayload($taller))
        ->assertRedirect(route('facturacion.index'));

    expect(Comprobante::query()->first()?->tipo)->toBe(TipoComprobante::FacturaC);
});

it('rechaza una factura que mezcla órdenes de talleres distintos', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $otro = Taller::factory()->create();
    $propia = OrdenTrabajo::factory()->create(['taller_id' => $taller->id]);
    $ajena = OrdenTrabajo::factory()->create(['taller_id' => $otro->id]);

    $this->actingAs($usuario)
        ->postJson(route('facturacion.store'), [
            ...comprobantePayload($taller),
            'orden_ids' => [$propia->id, $ajena->id],
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'taller_distinto');
});

it('acepta una factura con varias órdenes del mismo taller', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $primera = OrdenTrabajo::factory()->create(['taller_id' => $taller->id]);
    $segunda = OrdenTrabajo::factory()->create(['taller_id' => $taller->id]);

    $this->actingAs($usuario)
        ->post(route('facturacion.store'), [
            ...comprobantePayload($taller),
            'orden_ids' => [$primera->id, $segunda->id],
        ])
        ->assertRedirect(route('facturacion.index'));

    $comprobante = Comprobante::query()->first();

    expect($comprobante)->not->toBeNull()
        ->and($comprobante->ordenes()->pluck('ordenes.id')->sort()->values()->all())
        ->toBe([$primera->id, $segunda->id]);
});

it('genera el comprobante de una compra fiscal con el tipo que corresponde', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $proveedor = Proveedor::factory()->create();

    $this->actingAs($usuario)
        ->post(route('compras.store'), [
            ...compraPayload($taller->id, $proveedor->id),
            'tipo_comprobante' => TipoComprobante::FacturaB->value,
            'pto_venta' => 3,
            'numero' => 12,
        ])
        ->assertRedirect(route('compras.index'));

    $comprobante = Comprobante::query()->first();

    expect($comprobante)->not->toBeNull()
        ->and($comprobante->tipo)->toBe(TipoComprobante::FacturaB)
        ->and($comprobante->taller_id)->toBe($taller->id)
        ->and($comprobante->cuit_emisor)->toBe($proveedor->cuit);
});

it('rechaza una compra fiscal con tipo A si el taller es monotributo', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $proveedor = Proveedor::factory()->create();

    $this->actingAs($usuario)
        ->postJson(route('compras.store'), [
            ...compraPayload($taller->id, $proveedor->id),
            'tipo_comprobante' => TipoComprobante::FacturaA->value,
            'pto_venta' => 3,
            'numero' => 12,
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'tipo_comprobante_invalido');
});

it('deja ARCA apagada por defecto y el padrón no persiste', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create(['razon_social' => 'Pérez Motors']);
    $falso = new PadronFalso;
    $this->app->instance(ConsultarPadron::class, $falso);

    expect($taller->arca_activa)->toBeFalse()
        ->and($taller->arcaDisponible())->toBeFalse();

    $this->actingAs($usuario)
        ->getJson(route('padron.sugerir', ['cuit' => '20123456786', 'taller' => $taller->id]))
        ->assertOk()
        ->assertJsonPath('disponible', false)
        ->assertJsonPath('sugerencia', null);

    expect($falso->consultas)->toBe(0)
        ->and(Empresa::query()->count())->toBe(0)
        ->and(Proveedor::query()->count())->toBe(0);
});

it('sugiere el padrón sin guardar cuando ARCA está disponible', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create([
        'arca_activa' => true,
        'arca_crt_path' => 'arca/1/cert.crt',
        'arca_key_path' => 'arca/1/key.key',
        'arca_vence_el' => now()->addYear()->toDateString(),
    ]);
    $this->app->instance(ConsultarPadron::class, new PadronFalso);

    $this->actingAs($usuario)
        ->getJson(route('padron.sugerir', ['cuit' => '20123456786', 'taller' => $taller->id]))
        ->assertOk()
        ->assertJsonPath('sugerencia.razon_social', 'ACME SA')
        ->assertJsonPath('sugerencia.cond_iva', CondicionIva::ResponsableInscripto->value);

    expect(Empresa::query()->count())->toBe(0)
        ->and($taller->fresh()?->razon_social)->not->toBe('ACME SA');
});

it('carga un punto de venta y busca talleres por nombre en la ficha fiscal', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create(['razon_social' => 'Pérez Motors']);
    Taller::factory()->create(['razon_social' => 'Otro']);

    $this->actingAs($usuario)
        ->get(route('admin.fiscal', ['q' => 'perez']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/fiscal/index')
            ->has('listado.data', 1)
            ->where('listado.data.0.razon_social', 'Pérez Motors'),
        );

    $this->actingAs($usuario)
        ->post(route('admin.fiscal.puntos.store'), [
            'taller_id' => $taller->id,
            'numero' => 1,
            'alias' => 'Casa central',
        ])
        ->assertRedirect(route('admin.fiscal', ['taller' => $taller->id]));

    expect(PuntoVenta::query()->where('taller_id', $taller->id)->where('numero', 1)->exists())->toBeTrue();
});

it('rechaza un punto de venta que no está en la lista del taller', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    PuntoVenta::factory()->create([
        'taller_id' => $taller->id,
        'numero' => 1,
        'activo' => true,
    ]);

    $this->actingAs($usuario)
        ->postJson(route('facturacion.store'), [
            ...comprobantePayload($taller),
            'pto_venta' => 9,
        ])
        ->assertStatus(400)
        ->assertJsonPath('code', 'solicitud_invalida');
});

it('reserva el certificado ARCA al admin', function () {
    $administracion = User::factory()->administracion()->create();
    $taller = Taller::factory()->create();

    $this->actingAs($administracion)
        ->post(route('admin.fiscal.arca'), [
            'taller_id' => $taller->id,
            'activa' => '0',
            'ambiente' => 'homologacion',
        ])
        ->assertForbidden();
});

it('niega la ficha fiscal al mecánico puro', function () {
    $mecanico = User::factory()->mecanico()->create();

    $this->actingAs($mecanico)
        ->get(route('admin.fiscal'))
        ->assertForbidden();
});
