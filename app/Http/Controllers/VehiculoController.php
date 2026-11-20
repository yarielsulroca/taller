<?php

namespace App\Http\Controllers;

use App\Actions\Maestros\GuardarFotosVehiculo;
use App\Actions\Maestros\GuardarVehiculo;
use App\Domain\Vehiculos\VistaFoto;
use App\Http\Requests\Maestros\GuardarFotosVehiculoRequest;
use App\Http\Requests\Maestros\GuardarVehiculoRequest;
use App\Http\Requests\Maestros\ListarMaestroRequest;
use App\Models\FotoVehiculo;
use App\Models\OrdenTrabajo;
use App\Models\Vehiculo;
use App\Support\MaestroVista;
use App\Support\OpcionesMaestros;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class VehiculoController extends Controller
{
    public function index(ListarMaestroRequest $request): Response
    {
        $this->authorize('viewAny', Vehiculo::class);

        $q = $request->q();
        $vehiculos = Vehiculo::query()
            ->activos()
            ->with(['cliente', 'portada'])
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->orderBy('patente')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Vehiculo $vehiculo) => MaestroVista::vehiculo($vehiculo));

        $usuario = $request->user();

        return Inertia::render('vehiculos/index', [
            'filtros' => ['q' => $q],
            'vehiculos' => $vehiculos,
            'puedeEditar' => $usuario?->can('create', Vehiculo::class) ?? false,
            'puedeCrearOt' => $usuario?->can('create', OrdenTrabajo::class) ?? false,
            'puedeVerImportes' => $usuario?->puedeVerImportes() ?? false,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Vehiculo::class);

        return Inertia::render('vehiculos/formulario', [
            'vehiculo' => null,
            'fotos' => [],
            'opciones' => OpcionesMaestros::todas(),
            'puedeEditar' => true,
        ]);
    }

    public function store(GuardarVehiculoRequest $request, GuardarVehiculo $guardar): RedirectResponse
    {
        $vehiculo = $guardar->handle($request->validated());

        return to_route('vehiculos.edit', $vehiculo);
    }

    public function edit(Vehiculo $vehiculo): Response
    {
        $this->authorize('view', $vehiculo);

        $fotos = $vehiculo->fotos()
            ->activos()
            ->orderBy('id')
            ->get()
            ->map(fn (FotoVehiculo $foto) => MaestroVista::foto($foto));

        return Inertia::render('vehiculos/formulario', [
            'vehiculo' => MaestroVista::vehiculo($vehiculo),
            'fotos' => $fotos,
            'opciones' => OpcionesMaestros::todas(),
            'puedeEditar' => request()->user()?->can('update', $vehiculo) ?? false,
        ]);
    }

    public function update(GuardarVehiculoRequest $request, Vehiculo $vehiculo, GuardarVehiculo $guardar): RedirectResponse
    {
        $guardar->handle($request->validated(), $vehiculo);

        return to_route('vehiculos.index');
    }

    public function archivar(Vehiculo $vehiculo): RedirectResponse
    {
        $this->authorize('delete', $vehiculo);
        $vehiculo->archivar();

        return to_route('vehiculos.index');
    }

    public function guardarFotos(GuardarFotosVehiculoRequest $request, Vehiculo $vehiculo, GuardarFotosVehiculo $guardar): RedirectResponse
    {
        $guardar->handle(
            $vehiculo,
            $request->archivos(),
            VistaFoto::from((string) $request->validated('vista')),
            $request->validated('nota'),
        );

        return back();
    }

    public function portada(Vehiculo $vehiculo, FotoVehiculo $fotoVehiculo, GuardarFotosVehiculo $guardar): RedirectResponse
    {
        $this->authorize('update', $vehiculo);
        abort_unless($fotoVehiculo->vehiculo_id === $vehiculo->id, 404);
        $guardar->marcarPortada($fotoVehiculo);

        return back();
    }

    public function archivarFoto(Vehiculo $vehiculo, FotoVehiculo $fotoVehiculo): RedirectResponse
    {
        $this->authorize('update', $vehiculo);
        abort_unless($fotoVehiculo->vehiculo_id === $vehiculo->id, 404);
        $fotoVehiculo->archivar();

        return back();
    }
}
