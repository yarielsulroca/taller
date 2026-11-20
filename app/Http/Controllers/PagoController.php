<?php

namespace App\Http\Controllers;

use App\Actions\Economia\AnularMovimiento;
use App\Actions\Economia\RegistrarPago;
use App\Domain\Economia\SignoMovimiento;
use App\Domain\Roles\Permisos;
use App\Http\Requests\Economia\GuardarPagoRequest;
use App\Http\Requests\Economia\ListarEconomicoRequest;
use App\Models\Movimiento;
use App\Support\EconomiaVista;
use App\Support\OpcionesMaestros;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PagoController extends Controller
{
    public function index(ListarEconomicoRequest $request): Response
    {
        $this->authorize('viewAny', Movimiento::class);

        $q = $request->q();
        $taller = $request->integer('taller') ?: null;
        $estado = $request->string('estado')->toString();
        $desde = $request->date('desde');
        $hasta = $request->date('hasta');

        $listado = Movimiento::query()
            ->with(['taller', 'proveedor', 'trabajador', 'orden'])
            ->where('signo', SignoMovimiento::Egreso->value)
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->when($taller !== null, fn ($consulta) => $consulta->where('taller_id', $taller))
            ->when($estado !== '', fn ($consulta) => $consulta->where('estado', $estado))
            ->when($desde !== null, fn ($consulta) => $consulta->whereDate('fecha', '>=', $desde))
            ->when($hasta !== null, fn ($consulta) => $consulta->whereDate('fecha', '<=', $hasta))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Movimiento $movimiento) => EconomiaVista::movimiento($movimiento));

        return Inertia::render('pagos/index', [
            'listado' => $listado,
            'filtros' => [
                'q' => $q,
                'estado' => $estado,
                'taller' => $taller,
                'desde' => $desde?->toDateString(),
                'hasta' => $hasta?->toDateString(),
            ],
            'opciones' => OpcionesMaestros::todas(),
            'puedeCrear' => $request->user()?->can('create', Movimiento::class) ?? false,
            'puedeAnular' => Permisos::anularMovimiento($request->user()?->rolesDeTaller() ?? []),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Movimiento::class);

        return Inertia::render('pagos/formulario', [
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function store(GuardarPagoRequest $request, RegistrarPago $registrar): RedirectResponse
    {
        $registrar->handle($request->payload());

        return to_route('pagos.index');
    }

    public function anular(Movimiento $movimiento, AnularMovimiento $anular): RedirectResponse
    {
        abort_unless($movimiento->signo === SignoMovimiento::Egreso, 404);
        $this->authorize('anular', $movimiento);
        $anular->handle($movimiento);

        return to_route('pagos.index');
    }
}
