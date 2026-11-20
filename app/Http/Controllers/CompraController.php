<?php

namespace App\Http\Controllers;

use App\Actions\Economia\RegistrarCompra;
use App\Http\Requests\Economia\GuardarCompraRequest;
use App\Http\Requests\Economia\ListarEconomicoRequest;
use App\Models\Compra;
use App\Support\EconomiaVista;
use App\Support\OpcionesMaestros;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CompraController extends Controller
{
    public function index(ListarEconomicoRequest $request): Response
    {
        $this->authorize('viewAny', Compra::class);

        $q = $request->q();
        $taller = $request->integer('taller') ?: null;
        $estado = $request->string('estado')->toString();
        $desde = $request->date('desde');
        $hasta = $request->date('hasta');

        $listado = Compra::query()
            ->with(['taller', 'proveedor', 'orden'])
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->when($taller !== null, fn ($consulta) => $consulta->where('taller_id', $taller))
            ->when($estado !== '', fn ($consulta) => $consulta->where('estado_pago', $estado))
            ->when($desde !== null, fn ($consulta) => $consulta->whereDate('fecha', '>=', $desde))
            ->when($hasta !== null, fn ($consulta) => $consulta->whereDate('fecha', '<=', $hasta))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Compra $compra) => EconomiaVista::compra($compra));

        return Inertia::render('compras/index', [
            'listado' => $listado,
            'filtros' => [
                'q' => $q,
                'estado' => $estado,
                'taller' => $taller,
                'desde' => $desde?->toDateString(),
                'hasta' => $hasta?->toDateString(),
            ],
            'opciones' => OpcionesMaestros::todas(),
            'puedeCrear' => $request->user()?->can('create', Compra::class) ?? false,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Compra::class);

        return Inertia::render('compras/formulario', [
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function store(GuardarCompraRequest $request, RegistrarCompra $registrar): RedirectResponse
    {
        $registrar->handle($request->validated());

        return to_route('compras.index');
    }
}
