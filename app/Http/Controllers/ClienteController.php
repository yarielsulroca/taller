<?php

namespace App\Http\Controllers;

use App\Actions\Maestros\GuardarCliente;
use App\Http\Requests\Maestros\GuardarClienteRequest;
use App\Http\Requests\Maestros\ListarMaestroRequest;
use App\Models\Cliente;
use App\Support\MaestroVista;
use App\Support\OpcionesMaestros;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClienteController extends Controller
{
    public function index(ListarMaestroRequest $request): Response
    {
        $this->authorize('viewAny', Cliente::class);

        $q = $request->q();
        $clientes = Cliente::query()
            ->activos()
            ->with('empresa')
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Cliente $cliente) => MaestroVista::cliente($cliente));

        return Inertia::render('clientes/index', [
            'filtros' => ['q' => $q],
            'clientes' => $clientes,
            'puedeEditar' => $request->user()?->can('create', Cliente::class) ?? false,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Cliente::class);

        return Inertia::render('clientes/formulario', [
            'cliente' => null,
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function store(GuardarClienteRequest $request, GuardarCliente $guardar): RedirectResponse
    {
        $guardar->handle($request->validated());

        return to_route('clientes.index');
    }

    public function edit(Cliente $cliente): Response
    {
        $this->authorize('update', $cliente);

        return Inertia::render('clientes/formulario', [
            'cliente' => MaestroVista::cliente($cliente),
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function update(GuardarClienteRequest $request, Cliente $cliente, GuardarCliente $guardar): RedirectResponse
    {
        $guardar->handle($request->validated(), $cliente);

        return to_route('clientes.index');
    }

    public function archivar(Cliente $cliente): RedirectResponse
    {
        $this->authorize('delete', $cliente);
        $cliente->archivar();

        return to_route('clientes.index');
    }
}
