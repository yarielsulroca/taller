<?php

namespace App\Http\Controllers;

use App\Actions\Maestros\GuardarProveedor;
use App\Http\Requests\Maestros\GuardarProveedorRequest;
use App\Http\Requests\Maestros\ListarMaestroRequest;
use App\Models\Proveedor;
use App\Support\MaestroVista;
use App\Support\OpcionesMaestros;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProveedorController extends Controller
{
    public function index(ListarMaestroRequest $request): Response
    {
        $this->authorize('viewAny', Proveedor::class);

        $q = $request->q();
        $proveedores = Proveedor::query()
            ->activos()
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->orderBy('razon_social')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Proveedor $proveedor) => MaestroVista::proveedor($proveedor));

        return Inertia::render('proveedores/index', [
            'filtros' => ['q' => $q],
            'proveedores' => $proveedores,
            'puedeEditar' => $request->user()?->can('create', Proveedor::class) ?? false,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Proveedor::class);

        return Inertia::render('proveedores/formulario', [
            'proveedor' => null,
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function store(GuardarProveedorRequest $request, GuardarProveedor $guardar): RedirectResponse
    {
        $guardar->handle($request->validated());

        return to_route('proveedores.index');
    }

    public function edit(Proveedor $proveedor): Response
    {
        $this->authorize('update', $proveedor);

        return Inertia::render('proveedores/formulario', [
            'proveedor' => MaestroVista::proveedor($proveedor),
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function update(GuardarProveedorRequest $request, Proveedor $proveedor, GuardarProveedor $guardar): RedirectResponse
    {
        $guardar->handle($request->validated(), $proveedor);

        return to_route('proveedores.index');
    }

    public function archivar(Proveedor $proveedor): RedirectResponse
    {
        $this->authorize('delete', $proveedor);
        $proveedor->archivar();

        return to_route('proveedores.index');
    }
}
