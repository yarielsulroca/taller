<?php

namespace App\Http\Controllers;

use App\Actions\Maestros\GuardarEmpresa;
use App\Http\Requests\Maestros\GuardarEmpresaRequest;
use App\Http\Requests\Maestros\ListarMaestroRequest;
use App\Models\Empresa;
use App\Support\MaestroVista;
use App\Support\OpcionesMaestros;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class EmpresaController extends Controller
{
    public function index(ListarMaestroRequest $request): Response
    {
        $this->authorize('viewAny', Empresa::class);

        $q = $request->q();
        $empresas = Empresa::query()
            ->activos()
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->orderBy('razon_social')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Empresa $empresa) => MaestroVista::empresa($empresa));

        return Inertia::render('empresas/index', [
            'filtros' => ['q' => $q],
            'empresas' => $empresas,
            'puedeEditar' => $request->user()?->can('create', Empresa::class) ?? false,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Empresa::class);

        return Inertia::render('empresas/formulario', [
            'empresa' => null,
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function store(GuardarEmpresaRequest $request, GuardarEmpresa $guardar): RedirectResponse
    {
        $guardar->handle($request->validated());

        return to_route('empresas.index');
    }

    public function edit(Empresa $empresa): Response
    {
        $this->authorize('update', $empresa);

        return Inertia::render('empresas/formulario', [
            'empresa' => MaestroVista::empresa($empresa),
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function update(GuardarEmpresaRequest $request, Empresa $empresa, GuardarEmpresa $guardar): RedirectResponse
    {
        $guardar->handle($request->validated(), $empresa);

        return to_route('empresas.index');
    }

    public function archivar(Empresa $empresa): RedirectResponse
    {
        $this->authorize('delete', $empresa);
        $empresa->archivar();

        return to_route('empresas.index');
    }
}
