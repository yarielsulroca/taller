<?php

use App\Domain\Economia\EstadoMovimiento;
use App\Domain\Economia\EstadoPago;
use App\Domain\Economia\MedioPago;
use App\Domain\Economia\NaturalezaMovimiento;
use App\Domain\Economia\OrigenComprobante;
use App\Domain\Economia\SignoMovimiento;
use App\Domain\Economia\TipoComprobante;
use App\Domain\Ordenes\EstadoOT;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Comprobante;
use App\Models\Movimiento;
use App\Models\OrdenTrabajo;
use App\Models\Proveedor;
use App\Models\Taller;
use App\Models\User;
use App\Models\Vehiculo;
use Inertia\Testing\AssertableInertia as Assert;

it('en el dashboard sólo suma movimientos comprobados', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();

    Movimiento::factory()->create([
        'taller_id' => $taller->id,
        'fecha' => now()->toDateString(),
        'signo' => SignoMovimiento::Ingreso,
        'monto_centavos' => 10_000,
        'estado' => EstadoMovimiento::Comprobado,
        'medio' => MedioPago::Efectivo,
    ]);
    Movimiento::factory()->create([
        'taller_id' => $taller->id,
        'fecha' => now()->toDateString(),
        'signo' => SignoMovimiento::Ingreso,
        'monto_centavos' => 50_000,
        'estado' => EstadoMovimiento::Pendiente,
        'medio' => MedioPago::Transferencia,
    ]);
    Movimiento::factory()->create([
        'taller_id' => $taller->id,
        'fecha' => now()->toDateString(),
        'signo' => SignoMovimiento::Egreso,
        'naturaleza' => NaturalezaMovimiento::GastoOperativo,
        'monto_centavos' => 3_000,
        'estado' => EstadoMovimiento::Comprobado,
        'medio' => MedioPago::Efectivo,
    ]);

    $this->actingAs($usuario)
        ->get(route('dashboard', ['taller' => $taller->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('kpis.totales.ingresos', '100.00')
            ->where('kpis.totales.egresos', '30.00')
            ->where('kpis.totales.resultado', '70.00')
            ->where('kpis.totales.movimientos_pendientes', 1)
            ->has('kpis.desglose', 0)
            ->has('comparacion')
            ->has('serie')
            ->has('iva')
            ->has('alertas')
            ->where('comparacion.ingresos.actual', '100.00')
            ->where('iva.debito', '0.00'),
        );
});

it('con Todos desglosa los totales por taller', function () {
    $usuario = User::factory()->create();
    $norte = Taller::factory()->create(['razon_social' => 'Taller Norte']);
    $sur = Taller::factory()->create(['razon_social' => 'Taller Sur']);

    Movimiento::factory()->create([
        'taller_id' => $norte->id,
        'fecha' => now()->toDateString(),
        'signo' => SignoMovimiento::Ingreso,
        'monto_centavos' => 20_000,
        'estado' => EstadoMovimiento::Comprobado,
    ]);
    Movimiento::factory()->create([
        'taller_id' => $sur->id,
        'fecha' => now()->toDateString(),
        'signo' => SignoMovimiento::Ingreso,
        'monto_centavos' => 5_000,
        'estado' => EstadoMovimiento::Comprobado,
    ]);

    $this->actingAs($usuario)
        ->get(route('finanzas.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('finanzas/index')
            ->where('kpis.totales.ingresos', '250.00')
            ->has('kpis.desglose', 2)
            ->where('kpis.desglose.0.taller_nombre', 'Taller Norte')
            ->where('kpis.desglose.0.ingresos', '200.00'),
        );
});

it('busca cuentas por cobrar por el nombre del cliente', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $cliente = Cliente::factory()->create(['nombre' => 'Juan Pérez']);
    $vehiculo = Vehiculo::factory()->create(['cliente_id' => $cliente->id]);
    $orden = OrdenTrabajo::factory()->create([
        'taller_id' => $taller->id,
        'vehiculo_id' => $vehiculo->id,
        'cliente_id' => $cliente->id,
        'estado' => EstadoOT::PendientePago,
        'total_centavos' => 15_000,
    ]);
    OrdenTrabajo::factory()->create([
        'taller_id' => $taller->id,
        'estado' => EstadoOT::PendientePago,
        'total_centavos' => 8_000,
    ]);

    $this->actingAs($usuario)
        ->get(route('finanzas.cuentas-por-cobrar', ['q' => 'perez', 'taller' => $taller->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('finanzas/cuentas')
            ->has('listado', 1)
            ->where('listado.0.nombre', 'Juan Pérez')
            ->where('listado.0.saldo', '150.00'),
        );

    expect($orden->numero)->not->toBeEmpty();
});

it('busca cuentas por pagar por el nombre del proveedor', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $proveedor = Proveedor::factory()->create(['razon_social' => 'Repuestos Pérez']);

    Compra::factory()->create([
        'taller_id' => $taller->id,
        'proveedor_id' => $proveedor->id,
        'estado_pago' => EstadoPago::Pendiente,
        'total_centavos' => 12_100,
        'pagado_centavos' => 0,
    ]);
    Compra::factory()->create([
        'taller_id' => $taller->id,
        'estado_pago' => EstadoPago::Pendiente,
        'total_centavos' => 5_000,
    ]);

    $this->actingAs($usuario)
        ->get(route('finanzas.cuentas-por-pagar', ['q' => 'perez', 'taller' => $taller->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('finanzas/cuentas')
            ->has('listado', 1)
            ->where('listado.0.nombre', 'Repuestos Pérez')
            ->where('listado.0.saldo', '121.00'),
        );
});

it('calcula el IVA del período y lo desglosa por taller', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();

    Comprobante::factory()->create([
        'taller_id' => $taller->id,
        'origen' => OrigenComprobante::Taller,
        'tipo' => TipoComprobante::FacturaA,
        'es_fiscal' => true,
        'fecha' => now()->toDateString(),
        'iva_centavos' => 2_100,
        'total_centavos' => 12_100,
    ]);
    Comprobante::factory()->create([
        'taller_id' => $taller->id,
        'origen' => OrigenComprobante::Proveedor,
        'tipo' => TipoComprobante::FacturaA,
        'es_fiscal' => true,
        'fecha' => now()->toDateString(),
        'iva_centavos' => 210,
        'total_centavos' => 1_210,
    ]);

    $this->actingAs($usuario)
        ->get(route('finanzas.iva', ['taller' => $taller->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('finanzas/iva')
            ->where('iva.debito', '21.00')
            ->where('iva.credito', '2.10')
            ->where('iva.resultado', '18.90'),
        );
});

it('muestra la rentabilidad en la ficha de la orden', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $orden = OrdenTrabajo::factory()->create([
        'taller_id' => $taller->id,
        'total_centavos' => 20_000,
    ]);

    Movimiento::factory()->create([
        'taller_id' => $taller->id,
        'orden_id' => $orden->id,
        'signo' => SignoMovimiento::Ingreso,
        'monto_centavos' => 20_000,
        'estado' => EstadoMovimiento::Comprobado,
    ]);
    Movimiento::factory()->create([
        'taller_id' => $taller->id,
        'orden_id' => $orden->id,
        'signo' => SignoMovimiento::Egreso,
        'naturaleza' => NaturalezaMovimiento::CompraRepuesto,
        'monto_centavos' => 5_000,
        'estado' => EstadoMovimiento::Comprobado,
    ]);

    $this->actingAs($usuario)
        ->get(route('ordenes.show', $orden))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ordenes/show')
            ->where('rentabilidad.ingresos', '200.00')
            ->where('rentabilidad.egresos', '50.00')
            ->where('rentabilidad.resultado', '150.00'),
        );
});

it('exporta el CSV de movimientos comprobados', function () {
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create(['razon_social' => 'Taller Norte']);

    Movimiento::factory()->create([
        'taller_id' => $taller->id,
        'fecha' => now()->toDateString(),
        'signo' => SignoMovimiento::Ingreso,
        'monto_centavos' => 10_000,
        'estado' => EstadoMovimiento::Comprobado,
        'observaciones' => 'Cobro de prueba',
    ]);
    Movimiento::factory()->create([
        'taller_id' => $taller->id,
        'fecha' => now()->toDateString(),
        'signo' => SignoMovimiento::Ingreso,
        'monto_centavos' => 1_000,
        'estado' => EstadoMovimiento::Pendiente,
    ]);

    $respuesta = $this->actingAs($usuario)
        ->get(route('finanzas.exportar', ['taller' => $taller->id]));

    $respuesta
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $csv = $respuesta->streamedContent();

    expect($csv)
        ->toContain('Taller Norte')
        ->toContain('100.00')
        ->not->toContain('10.00');
});

it('oculta importes a recepción y niega las cuentas', function () {
    $usuario = User::factory()->recepcion()->create();
    $taller = Taller::factory()->create();

    Movimiento::factory()->create([
        'taller_id' => $taller->id,
        'fecha' => now()->toDateString(),
        'signo' => SignoMovimiento::Ingreso,
        'monto_centavos' => 10_000,
        'estado' => EstadoMovimiento::Comprobado,
    ]);

    $this->actingAs($usuario)
        ->get(route('dashboard', ['taller' => $taller->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('puedeVerImportes', false)
            ->where('kpis.totales.ingresos', null)
            ->where('kpis.totales.ot_abiertas', 0)
            ->where('comparacion', null)
            ->where('serie', null)
            ->where('iva', null)
            ->has('alertas'));

    $this->actingAs($usuario)
        ->get(route('finanzas.cuentas-por-cobrar'))
        ->assertForbidden();
});

it('niega finanzas al mecánico puro', function () {
    $usuario = User::factory()->mecanico()->create();

    $this->actingAs($usuario)
        ->get(route('finanzas.index'))
        ->assertForbidden();
});
