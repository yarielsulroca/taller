<?php

namespace App\Http\Controllers;

use App\Actions\Economia\ResumirFinanzas;
use App\Domain\Dinero;
use App\Http\Requests\Economia\ListarEconomicoRequest;
use App\Models\Cliente;
use App\Models\OrdenTrabajo;
use App\Models\Proveedor;
use App\Models\Taller;
use App\Models\Trabajador;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanzasController extends Controller
{
    public function index(ListarEconomicoRequest $request, ResumirFinanzas $resumen): Response
    {
        $this->authorize('acceder-contabilidad');

        $usuario = $request->user();
        $verImportes = $usuario?->puedeVerImportes() ?? false;
        $taller = $request->tallerId();
        $desde = $request->desde();
        $hasta = $request->hasta();

        return Inertia::render('finanzas/index', [
            'kpis' => $resumen->kpis($taller, $desde, $hasta, $verImportes),
            'pendientes' => $resumen->pendientes($taller, $verImportes),
            'medios' => $resumen->medios($taller, $desde, $hasta, $verImportes),
            'filtros' => [
                'taller' => $taller,
                'desde' => $desde->toDateString(),
                'hasta' => $hasta->toDateString(),
            ],
            'puedeVerImportes' => $verImportes,
        ]);
    }

    public function cuentasPorCobrar(ListarEconomicoRequest $request, ResumirFinanzas $resumen): Response
    {
        $this->authorize('acceder-contabilidad');
        abort_unless($request->user()?->puedeVerImportes() ?? false, 403);

        $taller = $request->tallerId();
        $q = $request->q();

        return Inertia::render('finanzas/cuentas', [
            'titulo' => 'Cuentas por cobrar',
            'descripcion' => 'Saldo de órdenes abiertas. Buscá por cliente.',
            'tipo' => 'cobrar',
            'listado' => $resumen->cuentasPorCobrar($taller, $q),
            'filtros' => [
                'q' => $q,
                'taller' => $taller,
            ],
        ]);
    }

    public function cuentasPorPagar(ListarEconomicoRequest $request, ResumirFinanzas $resumen): Response
    {
        $this->authorize('acceder-contabilidad');
        abort_unless($request->user()?->puedeVerImportes() ?? false, 403);

        $taller = $request->tallerId();
        $q = $request->q();

        return Inertia::render('finanzas/cuentas', [
            'titulo' => 'Cuentas por pagar',
            'descripcion' => 'Compras pendientes o parciales. Buscá por proveedor.',
            'tipo' => 'pagar',
            'listado' => $resumen->cuentasPorPagar($taller, $q),
            'filtros' => [
                'q' => $q,
                'taller' => $taller,
            ],
        ]);
    }

    public function iva(ListarEconomicoRequest $request, ResumirFinanzas $resumen): Response
    {
        $this->authorize('acceder-contabilidad');
        abort_unless($request->user()?->puedeVerImportes() ?? false, 403);

        $taller = $request->tallerId();
        $desde = $request->desde();
        $hasta = $request->hasta();

        return Inertia::render('finanzas/iva', [
            'iva' => $resumen->iva($taller, $desde, $hasta),
            'filtros' => [
                'taller' => $taller,
                'desde' => $desde->toDateString(),
                'hasta' => $hasta->toDateString(),
            ],
        ]);
    }

    public function exportar(ListarEconomicoRequest $request, ResumirFinanzas $resumen): StreamedResponse
    {
        $this->authorize('acceder-contabilidad');
        abort_unless($request->user()?->puedeVerImportes() ?? false, 403);

        $movimientos = $resumen->movimientosExportables(
            $request->tallerId(),
            $request->desde(),
            $request->hasta(),
        );

        $nombre = 'movimientos-'.$request->desde()->toDateString().'-'.$request->hasta()->toDateString().'.csv';

        return response()->streamDownload(function () use ($movimientos): void {
            $salida = fopen('php://output', 'w');

            if ($salida === false) {
                return;
            }

            fputcsv($salida, ['fecha', 'taller', 'signo', 'naturaleza', 'medio', 'contraparte', 'orden', 'monto']);

            foreach ($movimientos as $movimiento) {
                $taller = $movimiento->getRelation('taller');
                $orden = $movimiento->getRelation('orden');
                $cliente = $movimiento->getRelation('cliente');
                $proveedor = $movimiento->getRelation('proveedor');
                $trabajador = $movimiento->getRelation('trabajador');
                $contraparte = ($cliente instanceof Cliente ? $cliente->nombre : null)
                    ?? ($proveedor instanceof Proveedor ? $proveedor->razon_social : null)
                    ?? ($trabajador instanceof Trabajador ? $trabajador->nombre : null)
                    ?? '';

                fputcsv($salida, [
                    $movimiento->fecha->toDateString(),
                    $taller instanceof Taller ? $taller->razon_social : '',
                    $movimiento->signo->value,
                    $movimiento->naturaleza->value,
                    $movimiento->medio->value,
                    $contraparte,
                    $orden instanceof OrdenTrabajo ? $orden->numero : '',
                    Dinero::deCentavos($movimiento->monto_centavos)->formato(),
                ]);
            }

            fclose($salida);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
