<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Maestros\ArchivarTrabajador;
use App\Actions\Maestros\GuardarTrabajador;
use App\Http\Controllers\Controller;
use App\Http\Requests\Maestros\GuardarTrabajadorRequest;
use App\Http\Requests\Maestros\ListarMaestroRequest;
use App\Models\Trabajador;
use App\Support\MaestroVista;
use App\Support\OpcionesMaestros;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TrabajadorController extends Controller
{
    public function index(ListarMaestroRequest $request): Response
    {
        $this->authorize('viewAny', Trabajador::class);

        $q = $request->q();
        $trabajadores = Trabajador::query()
            ->activos()
            ->with('usuario')
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Trabajador $trabajador) => MaestroVista::trabajador($trabajador));

        return Inertia::render('admin/trabajadores/index', [
            'filtros' => ['q' => $q],
            'trabajadores' => $trabajadores,
            'puedeEditar' => $request->user()?->can('create', Trabajador::class) ?? false,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Trabajador::class);

        return Inertia::render('admin/trabajadores/formulario', [
            'trabajador' => null,
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function store(GuardarTrabajadorRequest $request, GuardarTrabajador $guardar): RedirectResponse
    {
        $guardar->handle($request->validated());

        return to_route('admin.trabajadores');
    }

    public function edit(Trabajador $trabajador): Response
    {
        $this->authorize('update', $trabajador);

        return Inertia::render('admin/trabajadores/formulario', [
            'trabajador' => MaestroVista::trabajador($trabajador),
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function update(GuardarTrabajadorRequest $request, Trabajador $trabajador, GuardarTrabajador $guardar): RedirectResponse
    {
        $guardar->handle($request->validated(), $trabajador);

        return to_route('admin.trabajadores');
    }

    public function archivar(Trabajador $trabajador, ArchivarTrabajador $archivar): RedirectResponse
    {
        $this->authorize('delete', $trabajador);
        $archivar->handle($trabajador);

        return to_route('admin.trabajadores');
    }
}
