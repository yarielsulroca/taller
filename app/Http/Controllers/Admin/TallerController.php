<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Maestros\GuardarTaller;
use App\Http\Controllers\Controller;
use App\Http\Requests\Maestros\GuardarTallerRequest;
use App\Http\Requests\Maestros\ListarMaestroRequest;
use App\Models\Taller;
use App\Support\MaestroVista;
use App\Support\OpcionesMaestros;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TallerController extends Controller
{
    public function index(ListarMaestroRequest $request): Response
    {
        $this->authorize('viewAny', Taller::class);

        $q = $request->q();
        $talleres = Taller::query()
            ->activos()
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->orderBy('razon_social')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Taller $taller) => MaestroVista::taller($taller));

        return Inertia::render('admin/talleres/index', [
            'filtros' => ['q' => $q],
            'listado' => $talleres,
            'puedeEditar' => $request->user()?->can('create', Taller::class) ?? false,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Taller::class);

        return Inertia::render('admin/talleres/formulario', [
            'taller' => null,
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function store(GuardarTallerRequest $request, GuardarTaller $guardar): RedirectResponse
    {
        $datos = $request->validated();
        $logo = $request->file('logo');

        if ($logo !== null) {
            $datos['logo'] = $logo;
        }

        $guardar->handle($datos);

        return to_route('admin.talleres');
    }

    public function edit(Taller $taller): Response
    {
        $this->authorize('update', $taller);

        return Inertia::render('admin/talleres/formulario', [
            'taller' => MaestroVista::taller($taller),
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function update(GuardarTallerRequest $request, Taller $taller, GuardarTaller $guardar): RedirectResponse
    {
        $datos = $request->validated();
        $logo = $request->file('logo');

        if ($logo !== null) {
            $datos['logo'] = $logo;
        }

        $guardar->handle($datos, $taller);

        return to_route('admin.talleres');
    }

    public function archivar(Taller $taller): RedirectResponse
    {
        $this->authorize('delete', $taller);
        $taller->archivar();

        return to_route('admin.talleres');
    }
}
