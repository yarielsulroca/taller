<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Fiscal\DesactivarPuntoVenta;
use App\Actions\Fiscal\GuardarConexionArca;
use App\Actions\Fiscal\GuardarPuntoVenta;
use App\Domain\Roles\Permisos;
use App\Http\Controllers\Controller;
use App\Http\Requests\Fiscal\GuardarConexionArcaRequest;
use App\Http\Requests\Fiscal\GuardarPuntoVentaRequest;
use App\Http\Requests\Maestros\ListarMaestroRequest;
use App\Models\PuntoVenta;
use App\Models\Taller;
use App\Models\User;
use App\Support\MaestroVista;
use App\Support\OpcionesMaestros;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class FiscalTallerController extends Controller
{
    public function index(ListarMaestroRequest $request): Response
    {
        $this->authorize('viewAny', Taller::class);

        $tallerId = $request->integer('taller') ?: null;
        $taller = $tallerId !== null
            ? Taller::query()->activos()->find($tallerId)
            : null;
        $q = $request->q();

        $listado = Taller::query()
            ->activos()
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->orderBy('razon_social')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Taller $item) => MaestroVista::taller($item));

        $usuario = $request->user();

        return Inertia::render('admin/fiscal/index', [
            'filtros' => [
                'q' => $q,
                'taller' => $tallerId,
            ],
            'listado' => $listado,
            'taller' => $taller instanceof Taller ? MaestroVista::tallerFiscal($taller) : null,
            'opciones' => OpcionesMaestros::todas(),
            'puedeEditar' => $usuario?->can('create', Taller::class) ?? false,
            'puedeArca' => $usuario instanceof User
                && Permisos::gestionarArca($usuario->rolesDeTaller()),
        ]);
    }

    public function guardarPunto(GuardarPuntoVentaRequest $request, GuardarPuntoVenta $guardar): RedirectResponse
    {
        $taller = Taller::query()->activos()->findOrFail((int) $request->validated('taller_id'));
        $this->authorize('update', $taller);
        $guardar->handle($taller, $request->validated());

        return to_route('admin.fiscal', ['taller' => $taller->id]);
    }

    public function desactivarPunto(PuntoVenta $puntoVenta, DesactivarPuntoVenta $desactivar): RedirectResponse
    {
        $puntoVenta->loadMissing('taller');
        $taller = $puntoVenta->taller;
        abort_unless($taller instanceof Taller, 404);
        $this->authorize('update', $taller);
        $desactivar->handle($puntoVenta);

        return to_route('admin.fiscal', ['taller' => $puntoVenta->taller_id]);
    }

    public function guardarArca(GuardarConexionArcaRequest $request, GuardarConexionArca $guardar): RedirectResponse
    {
        $taller = Taller::query()->activos()->findOrFail((int) $request->validated('taller_id'));
        $this->authorize('update', $taller);

        $guardar->handle($taller, [
            ...$request->validated(),
            'activa' => $request->boolean('activa'),
            'certificado' => $request->file('certificado'),
            'clave' => $request->file('clave'),
        ]);

        return to_route('admin.fiscal', ['taller' => $taller->id]);
    }
}
