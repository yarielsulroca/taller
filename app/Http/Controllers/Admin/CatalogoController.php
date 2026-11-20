<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Maestros\GuardarRubro;
use App\Actions\Maestros\GuardarTipoPago;
use App\Http\Controllers\Controller;
use App\Http\Requests\Maestros\GuardarRubroRequest;
use App\Http\Requests\Maestros\GuardarTipoPagoRequest;
use App\Http\Requests\Maestros\ListarMaestroRequest;
use App\Models\Rubro;
use App\Models\TipoPago;
use App\Support\MaestroVista;
use App\Support\OpcionesMaestros;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CatalogoController extends Controller
{
    public function index(ListarMaestroRequest $request): Response
    {
        $this->authorize('viewAny', Rubro::class);

        $q = $request->q();

        $rubros = Rubro::query()
            ->activos()
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->orderBy('nombre')
            ->get()
            ->map(fn (Rubro $rubro) => MaestroVista::rubro($rubro));

        $tiposPago = TipoPago::query()
            ->activos()
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->orderBy('nombre')
            ->get()
            ->map(fn (TipoPago $tipo) => MaestroVista::tipoPago($tipo));

        return Inertia::render('admin/index', [
            'filtros' => ['q' => $q],
            'rubros' => $rubros,
            'tiposPago' => $tiposPago,
            'opciones' => OpcionesMaestros::todas(),
            'puedeEditar' => $request->user()?->can('create', Rubro::class) ?? false,
        ]);
    }

    public function storeRubro(GuardarRubroRequest $request, GuardarRubro $guardar): RedirectResponse
    {
        $guardar->handle($request->validated());

        return to_route('admin.index');
    }

    public function updateRubro(GuardarRubroRequest $request, Rubro $rubro, GuardarRubro $guardar): RedirectResponse
    {
        $guardar->handle($request->validated(), $rubro);

        return to_route('admin.index');
    }

    public function archivarRubro(Rubro $rubro): RedirectResponse
    {
        $this->authorize('delete', $rubro);
        $rubro->archivar();

        return to_route('admin.index');
    }

    public function storeTipoPago(GuardarTipoPagoRequest $request, GuardarTipoPago $guardar): RedirectResponse
    {
        $guardar->handle($request->validated());

        return to_route('admin.index');
    }

    public function updateTipoPago(GuardarTipoPagoRequest $request, TipoPago $tipoPago, GuardarTipoPago $guardar): RedirectResponse
    {
        $guardar->handle($request->validated(), $tipoPago);

        return to_route('admin.index');
    }

    public function archivarTipoPago(TipoPago $tipoPago): RedirectResponse
    {
        $this->authorize('delete', $tipoPago);
        $tipoPago->archivar();

        return to_route('admin.index');
    }
}
