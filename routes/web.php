<?php

use App\Domain\Busqueda\RecursoBusqueda;
use App\Http\Controllers\Admin\AuditoriaController;
use App\Http\Controllers\Admin\CatalogoController;
use App\Http\Controllers\Admin\FiscalTallerController;
use App\Http\Controllers\Admin\PeriodoController;
use App\Http\Controllers\Admin\TallerController;
use App\Http\Controllers\Admin\TrabajadorController;
use App\Http\Controllers\BusquedaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CobroController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\ComprobanteController;
use App\Http\Controllers\ComprobantePagoOcrController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\FinanzasController;
use App\Http\Controllers\GastoFijoController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\OrdenTrabajoController;
use App\Http\Controllers\PadronController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\TextoController;
use App\Http\Controllers\VehiculoController;
use App\Http\Controllers\VencimientoController;
use App\Http\Middleware\RestrictMecanicoPuro;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'verified', RestrictMecanicoPuro::class])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('texto/sugerencias', [TextoController::class, 'sugerencias'])->name('texto.sugerencias');
    Route::post('texto/corregir', [TextoController::class, 'corregir'])->name('texto.corregir');
    Route::post('texto/registrar', [TextoController::class, 'registrar'])->name('texto.registrar');
    Route::get('notificaciones', [NotificacionController::class, 'index'])->name('notificaciones.index');
    Route::get('notificaciones/contador', [NotificacionController::class, 'contador'])->name('notificaciones.contador');
    Route::get('notificaciones/stream', [NotificacionController::class, 'stream'])->name('notificaciones.stream');
    Route::post('notificaciones/chequear-cumplimiento', [NotificacionController::class, 'chequear'])->name('notificaciones.chequear');
    Route::post('notificaciones/{notificacion}/leer', [NotificacionController::class, 'leer'])->name('notificaciones.leer');
    Route::get('buscar/{recurso}', BusquedaController::class)
        ->whereIn('recurso', array_column(RecursoBusqueda::cases(), 'value'))
        ->name('buscar');

    Route::get('ordenes', [OrdenTrabajoController::class, 'index'])->name('ordenes.index');
    Route::get('ordenes/crear', [OrdenTrabajoController::class, 'create'])->name('ordenes.create');
    Route::get('ordenes/agenda', [OrdenTrabajoController::class, 'agenda'])->name('ordenes.agenda');
    Route::get('ordenes/historial/{vehiculo}', [OrdenTrabajoController::class, 'historial'])->name('ordenes.historial');
    Route::get('ordenes/historial/{vehiculo}/resumen', [OrdenTrabajoController::class, 'historialResumen'])->name('ordenes.historial.resumen');
    Route::post('ordenes', [OrdenTrabajoController::class, 'store'])->name('ordenes.store');
    Route::get('ordenes/{orden}', [OrdenTrabajoController::class, 'show'])->name('ordenes.show');
    Route::get('ordenes/{orden}/impresion', [OrdenTrabajoController::class, 'impresion'])->name('ordenes.impresion');
    Route::get('ordenes/{orden}/presupuesto', [OrdenTrabajoController::class, 'presupuesto'])->name('ordenes.presupuesto');
    Route::post('ordenes/{orden}/estado', [OrdenTrabajoController::class, 'transicionar'])->name('ordenes.estado');
    Route::post('ordenes/{orden}/items', [OrdenTrabajoController::class, 'guardarItem'])->name('ordenes.items.store');
    Route::put('ordenes/{orden}/items/{item}', [OrdenTrabajoController::class, 'actualizarItem'])->name('ordenes.items.update');
    Route::post('ordenes/{orden}/items/{item}/quitar', [OrdenTrabajoController::class, 'quitarItem'])->name('ordenes.items.quitar');
    Route::post('ordenes/{orden}/items/{item}/marcar', [OrdenTrabajoController::class, 'marcarItem'])->name('ordenes.items.marcar');
    Route::post('ordenes/{orden}/evidencias', [OrdenTrabajoController::class, 'evidencia'])->name('ordenes.evidencias.store');
    Route::post('ordenes/{orden}/evidencias/{evidencia}/archivar', [OrdenTrabajoController::class, 'archivarEvidencia'])->name('ordenes.evidencias.archivar');
    Route::post('ordenes/{orden}/participaciones', [OrdenTrabajoController::class, 'participacion'])->name('ordenes.participaciones.store');

    Route::get('vehiculos', [VehiculoController::class, 'index'])->name('vehiculos.index');
    Route::get('vehiculos/crear', [VehiculoController::class, 'create'])->name('vehiculos.create');
    Route::post('vehiculos', [VehiculoController::class, 'store'])->name('vehiculos.store');
    Route::get('vehiculos/{vehiculo}/editar', [VehiculoController::class, 'edit'])->name('vehiculos.edit');
    Route::put('vehiculos/{vehiculo}', [VehiculoController::class, 'update'])->name('vehiculos.update');
    Route::post('vehiculos/{vehiculo}/archivar', [VehiculoController::class, 'archivar'])->name('vehiculos.archivar');
    Route::post('vehiculos/{vehiculo}/fotos', [VehiculoController::class, 'guardarFotos'])->name('vehiculos.fotos.store');
    Route::post('vehiculos/{vehiculo}/fotos/{foto_vehiculo}/portada', [VehiculoController::class, 'portada'])->name('vehiculos.fotos.portada');
    Route::post('vehiculos/{vehiculo}/fotos/{foto_vehiculo}/archivar', [VehiculoController::class, 'archivarFoto'])->name('vehiculos.fotos.archivar');

    Route::get('clientes', [ClienteController::class, 'index'])->name('clientes.index');
    Route::get('clientes/crear', [ClienteController::class, 'create'])->name('clientes.create');
    Route::post('clientes', [ClienteController::class, 'store'])->name('clientes.store');
    Route::get('clientes/{cliente}/editar', [ClienteController::class, 'edit'])->name('clientes.edit');
    Route::put('clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');
    Route::post('clientes/{cliente}/archivar', [ClienteController::class, 'archivar'])->name('clientes.archivar');

    Route::get('empresas', [EmpresaController::class, 'index'])->name('empresas.index');
    Route::get('empresas/crear', [EmpresaController::class, 'create'])->name('empresas.create');
    Route::post('empresas', [EmpresaController::class, 'store'])->name('empresas.store');
    Route::get('empresas/{empresa}/editar', [EmpresaController::class, 'edit'])->name('empresas.edit');
    Route::put('empresas/{empresa}', [EmpresaController::class, 'update'])->name('empresas.update');
    Route::post('empresas/{empresa}/archivar', [EmpresaController::class, 'archivar'])->name('empresas.archivar');

    Route::get('proveedores', [ProveedorController::class, 'index'])->name('proveedores.index');
    Route::get('proveedores/crear', [ProveedorController::class, 'create'])->name('proveedores.create');
    Route::post('proveedores', [ProveedorController::class, 'store'])->name('proveedores.store');
    Route::get('proveedores/{proveedor}/editar', [ProveedorController::class, 'edit'])->name('proveedores.edit');
    Route::put('proveedores/{proveedor}', [ProveedorController::class, 'update'])->name('proveedores.update');
    Route::post('proveedores/{proveedor}/archivar', [ProveedorController::class, 'archivar'])->name('proveedores.archivar');

    Route::get('vencimientos', [VencimientoController::class, 'index'])->name('vencimientos.index');
    Route::post('vencimientos/{vencimiento}/pagar', [VencimientoController::class, 'pagar'])->name('vencimientos.pagar');
    Route::post('vencimientos/{vencimiento}/omitir', [VencimientoController::class, 'omitir'])->name('vencimientos.omitir');
    Route::post('vencimientos/gastos-fijos', [GastoFijoController::class, 'store'])->name('vencimientos.gastos-fijos.store');
    Route::put('vencimientos/gastos-fijos/{gasto_fijo}', [GastoFijoController::class, 'update'])->name('vencimientos.gastos-fijos.update');
    Route::post('vencimientos/gastos-fijos/{gasto_fijo}/archivar', [GastoFijoController::class, 'archivar'])->name('vencimientos.gastos-fijos.archivar');

    Route::get('finanzas', [FinanzasController::class, 'index'])->name('finanzas.index');
    Route::get('finanzas/cuentas-por-cobrar', [FinanzasController::class, 'cuentasPorCobrar'])->name('finanzas.cuentas-por-cobrar');
    Route::get('finanzas/cuentas-por-pagar', [FinanzasController::class, 'cuentasPorPagar'])->name('finanzas.cuentas-por-pagar');
    Route::get('finanzas/iva', [FinanzasController::class, 'iva'])->name('finanzas.iva');
    Route::get('finanzas/exportar', [FinanzasController::class, 'exportar'])->name('finanzas.exportar');

    Route::get('facturacion', [ComprobanteController::class, 'index'])->name('facturacion.index');
    Route::get('facturacion/crear', [ComprobanteController::class, 'create'])->name('facturacion.create');
    Route::post('facturacion/ocr', [ComprobanteController::class, 'ocr'])->name('facturacion.ocr');
    Route::post('facturacion', [ComprobanteController::class, 'store'])->name('facturacion.store');

    Route::get('cobros', [CobroController::class, 'index'])->name('cobros.index');
    Route::get('cobros/crear', [CobroController::class, 'create'])->name('cobros.create');
    Route::post('cobros/ocr', ComprobantePagoOcrController::class)->name('cobros.ocr');
    Route::post('cobros', [CobroController::class, 'store'])->name('cobros.store');
    Route::post('cobros/{movimiento}/anular', [CobroController::class, 'anular'])->name('cobros.anular');

    Route::get('pagos', [PagoController::class, 'index'])->name('pagos.index');
    Route::get('pagos/crear', [PagoController::class, 'create'])->name('pagos.create');
    Route::post('pagos/ocr', ComprobantePagoOcrController::class)->name('pagos.ocr');
    Route::post('pagos', [PagoController::class, 'store'])->name('pagos.store');
    Route::post('pagos/{movimiento}/anular', [PagoController::class, 'anular'])->name('pagos.anular');

    Route::get('compras', [CompraController::class, 'index'])->name('compras.index');
    Route::get('compras/crear', [CompraController::class, 'create'])->name('compras.create');
    Route::post('compras', [CompraController::class, 'store'])->name('compras.store');

    Route::get('admin', [CatalogoController::class, 'index'])->name('admin.index');
    Route::post('admin/rubros', [CatalogoController::class, 'storeRubro'])->name('admin.rubros.store');
    Route::put('admin/rubros/{rubro}', [CatalogoController::class, 'updateRubro'])->name('admin.rubros.update');
    Route::post('admin/rubros/{rubro}/archivar', [CatalogoController::class, 'archivarRubro'])->name('admin.rubros.archivar');
    Route::post('admin/tipos-pago', [CatalogoController::class, 'storeTipoPago'])->name('admin.tipos-pago.store');
    Route::put('admin/tipos-pago/{tipo_pago}', [CatalogoController::class, 'updateTipoPago'])->name('admin.tipos-pago.update');
    Route::post('admin/tipos-pago/{tipo_pago}/archivar', [CatalogoController::class, 'archivarTipoPago'])->name('admin.tipos-pago.archivar');

    Route::get('admin/talleres', [TallerController::class, 'index'])->name('admin.talleres');
    Route::get('admin/talleres/crear', [TallerController::class, 'create'])->name('admin.talleres.crear');
    Route::post('admin/talleres', [TallerController::class, 'store'])->name('admin.talleres.store');
    Route::get('admin/talleres/{taller}/editar', [TallerController::class, 'edit'])->name('admin.talleres.editar');
    Route::put('admin/talleres/{taller}', [TallerController::class, 'update'])->name('admin.talleres.update');
    Route::post('admin/talleres/{taller}/archivar', [TallerController::class, 'archivar'])->name('admin.talleres.archivar');

    Route::get('admin/fiscal', [FiscalTallerController::class, 'index'])->name('admin.fiscal');
    Route::post('admin/fiscal/puntos', [FiscalTallerController::class, 'guardarPunto'])->name('admin.fiscal.puntos.store');
    Route::post('admin/fiscal/puntos/{punto_venta}/desactivar', [FiscalTallerController::class, 'desactivarPunto'])->name('admin.fiscal.puntos.desactivar');
    Route::post('admin/fiscal/arca', [FiscalTallerController::class, 'guardarArca'])->name('admin.fiscal.arca');

    Route::get('fiscal/tipo-comprobante', [PadronController::class, 'tipoComprobante'])->name('fiscal.tipo-comprobante');
    Route::get('padron/estado', [PadronController::class, 'estado'])->name('padron.estado');
    Route::get('padron/{cuit}', [PadronController::class, 'sugerir'])->name('padron.sugerir')->where('cuit', '[0-9]{11}');

    Route::get('admin/trabajadores', [TrabajadorController::class, 'index'])->name('admin.trabajadores');
    Route::get('admin/trabajadores/crear', [TrabajadorController::class, 'create'])->name('admin.trabajadores.crear');
    Route::post('admin/trabajadores', [TrabajadorController::class, 'store'])->name('admin.trabajadores.store');
    Route::get('admin/trabajadores/{trabajador}/editar', [TrabajadorController::class, 'edit'])->name('admin.trabajadores.editar');
    Route::put('admin/trabajadores/{trabajador}', [TrabajadorController::class, 'update'])->name('admin.trabajadores.update');
    Route::post('admin/trabajadores/{trabajador}/archivar', [TrabajadorController::class, 'archivar'])->name('admin.trabajadores.archivar');

    Route::get('admin/auditoria', [AuditoriaController::class, 'index'])->name('admin.auditoria');
    Route::get('admin/periodos', [PeriodoController::class, 'index'])->name('admin.periodos');
    Route::post('admin/periodos', [PeriodoController::class, 'store'])->name('admin.periodos.store');
    Route::post('admin/periodos/{periodo}/reabrir', [PeriodoController::class, 'reabrir'])->name('admin.periodos.reabrir');
});

require __DIR__.'/settings.php';
