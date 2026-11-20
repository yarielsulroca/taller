<?php

namespace App\Http\Controllers;

use App\Actions\Economia\CalcularRentabilidadOT;
use App\Actions\Ordenes\AbrirOT;
use App\Actions\Ordenes\ArchivarEvidenciaOT;
use App\Actions\Ordenes\CambiarEstadoOT;
use App\Actions\Ordenes\GuardarEvidenciaOT;
use App\Actions\Ordenes\GuardarItemOT;
use App\Actions\Ordenes\GuardarParticipacionOT;
use App\Domain\Ordenes\EstadoOT;
use App\Domain\Ordenes\MomentoEvidencia;
use App\Http\Requests\Ordenes\AbrirOrdenRequest;
use App\Http\Requests\Ordenes\CambiarEstadoOrdenRequest;
use App\Http\Requests\Ordenes\GuardarEvidenciaOrdenRequest;
use App\Http\Requests\Ordenes\GuardarItemOrdenRequest;
use App\Http\Requests\Ordenes\ListarOrdenesRequest;
use App\Models\EvidenciaOT;
use App\Models\ItemOT;
use App\Models\OrdenTrabajo;
use App\Models\User;
use App\Models\Vehiculo;
use App\Support\OpcionesMaestros;
use App\Support\OrdenVista;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrdenTrabajoController extends Controller
{
    public function index(ListarOrdenesRequest $request): Response
    {
        $this->authorize('viewAny', OrdenTrabajo::class);

        $usuario = $request->user();
        $verImportes = $usuario?->puedeVerImportes() ?? false;
        $q = $request->q();
        $taller = $request->integer('taller') ?: null;
        $estado = $request->string('estado')->toString();
        $desde = $request->date('desde');
        $hasta = $request->date('hasta');

        $ordenes = OrdenTrabajo::query()
            ->with(['taller', 'vehiculo', 'cliente'])
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->when($taller !== null, fn ($consulta) => $consulta->where('taller_id', $taller))
            ->when($estado !== '', fn ($consulta) => $consulta->where('estado', $estado))
            ->when($desde !== null, fn ($consulta) => $consulta->whereDate('created_at', '>=', $desde))
            ->when($hasta !== null, fn ($consulta) => $consulta->whereDate('created_at', '<=', $hasta))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (OrdenTrabajo $orden) => OrdenVista::listado($orden, $verImportes));

        return Inertia::render('ordenes/index', [
            'listado' => $ordenes,
            'filtros' => [
                'q' => $q,
                'estado' => $estado,
                'taller' => $taller,
                'desde' => $desde?->toDateString(),
                'hasta' => $hasta?->toDateString(),
            ],
            'opciones' => OpcionesMaestros::todas(),
            'puedeCrear' => $usuario?->can('create', OrdenTrabajo::class) ?? false,
            'puedeVerImportes' => $verImportes,
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', OrdenTrabajo::class);

        $vehiculoId = $request->integer('vehiculo') ?: null;
        $vehiculo = $vehiculoId !== null
            ? Vehiculo::query()->with('cliente')->find($vehiculoId)
            : null;

        return Inertia::render('ordenes/formulario', [
            'opciones' => OpcionesMaestros::todas(),
            'vehiculoInicial' => $vehiculo === null ? null : [
                'id' => $vehiculo->id,
                'etiqueta' => trim($vehiculo->patente.' · '.$vehiculo->marca.' '.$vehiculo->modelo),
                'km' => $vehiculo->km_actual,
            ],
        ]);
    }

    public function store(AbrirOrdenRequest $request, AbrirOT $abrir): RedirectResponse
    {
        $orden = $abrir->handle($request->validated(), $request->user());

        return to_route('ordenes.show', $orden);
    }

    public function show(OrdenTrabajo $orden, CalcularRentabilidadOT $calcular): Response
    {
        $this->authorize('view', $orden);
        $usuario = request()->user();
        abort_unless($usuario instanceof User, 401);

        return Inertia::render('ordenes/show', [
            'orden' => OrdenVista::ficha($orden, $usuario),
            'rentabilidad' => $usuario->puedeVerImportes() ? $calcular->vista($orden) : null,
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function agenda(Request $request): Response
    {
        $this->authorize('viewAny', OrdenTrabajo::class);

        $usuario = $request->user();
        $verImportes = $usuario?->puedeVerImportes() ?? false;
        $trabajadorId = $usuario?->trabajador_id;

        $ordenes = OrdenTrabajo::query()
            ->with(['taller', 'vehiculo', 'cliente'])
            ->whereIn('estado', [EstadoOT::Revision->value, EstadoOT::EnTaller->value, EstadoOT::Iniciado->value])
            ->whereDate('created_at', today())
            ->when(
                $usuario?->esSoloMecanico() && $trabajadorId,
                fn ($consulta) => $consulta->where('mecanico_responsable_id', $trabajadorId),
            )
            ->orderBy('id')
            ->get()
            ->map(fn (OrdenTrabajo $orden) => OrdenVista::listado($orden, $verImportes));

        return Inertia::render('ordenes/agenda', [
            'ordenes' => $ordenes,
        ]);
    }

    public function historial(Vehiculo $vehiculo, ListarOrdenesRequest $request): Response
    {
        $this->authorize('view', $vehiculo);

        $usuario = $request->user();
        $verImportes = $usuario?->puedeVerImportes() ?? false;
        $q = $request->q();

        $ordenes = OrdenTrabajo::query()
            ->with(['taller', 'vehiculo', 'cliente', 'items'])
            ->where('vehiculo_id', $vehiculo->id)
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->when($request->date('desde'), fn ($consulta, $desde) => $consulta->whereDate('created_at', '>=', $desde))
            ->when($request->date('hasta'), fn ($consulta, $hasta) => $consulta->whereDate('created_at', '<=', $hasta))
            ->latest()
            ->get()
            ->map(fn (OrdenTrabajo $orden) => [
                ...OrdenVista::listado($orden, $verImportes),
                'diagnostico' => $orden->diagnostico,
                'operaciones' => $orden->items->map(fn ($item) => $item->descripcion)->values()->all(),
            ]);

        return Inertia::render('ordenes/historial', [
            'vehiculo' => [
                'id' => $vehiculo->id,
                'patente' => $vehiculo->patente,
                'marca' => $vehiculo->marca,
                'modelo' => $vehiculo->modelo,
            ],
            'ordenes' => $ordenes,
            'filtros' => [
                'q' => $q,
                'desde' => $request->date('desde')?->toDateString(),
                'hasta' => $request->date('hasta')?->toDateString(),
            ],
        ]);
    }

    /**
     * Historial corto para la subtablita expandible del listado de vehículos.
     */
    public function historialResumen(Vehiculo $vehiculo, Request $request): JsonResponse
    {
        $this->authorize('view', $vehiculo);

        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);

        $verImportes = $usuario->puedeVerImportes();
        $limite = max(1, min(50, (int) $request->integer('limite', 20)));

        $ordenes = OrdenTrabajo::query()
            ->with(['taller', 'vehiculo', 'cliente'])
            ->where('vehiculo_id', $vehiculo->id)
            ->latest()
            ->limit($limite)
            ->get()
            ->map(fn (OrdenTrabajo $orden) => OrdenVista::listado($orden, $verImportes))
            ->values()
            ->all();

        return response()->json([
            'ordenes' => $ordenes,
            'total' => OrdenTrabajo::query()->where('vehiculo_id', $vehiculo->id)->count(),
            'puede_crear' => $usuario->can('create', OrdenTrabajo::class),
            'puede_ver_importes' => $verImportes,
        ]);
    }

    public function impresion(OrdenTrabajo $orden): Response
    {
        $this->authorize('view', $orden);
        $usuario = request()->user();
        abort_unless($usuario?->puedeVerImportes() ?? false, 403);

        return Inertia::render('ordenes/impresion', [
            'orden' => OrdenVista::ficha($orden, $usuario),
            'tipo' => 'ot',
        ]);
    }

    public function presupuesto(OrdenTrabajo $orden): Response
    {
        $this->authorize('view', $orden);
        $usuario = request()->user();
        abort_unless($usuario?->puedeVerImportes() ?? false, 403);

        return Inertia::render('ordenes/impresion', [
            'orden' => OrdenVista::ficha($orden, $usuario),
            'tipo' => 'presupuesto',
        ]);
    }

    public function transicionar(CambiarEstadoOrdenRequest $request, OrdenTrabajo $orden, CambiarEstadoOT $cambiar): RedirectResponse
    {
        $cambiar->handle(
            $orden,
            EstadoOT::from((string) $request->validated('hacia')),
            $request->user(),
            $request->validated(),
        );

        return back();
    }

    public function guardarItem(GuardarItemOrdenRequest $request, OrdenTrabajo $orden, GuardarItemOT $guardar): RedirectResponse
    {
        $guardar->handle($orden, $request->validated(), $request->user());

        return back();
    }

    public function actualizarItem(GuardarItemOrdenRequest $request, OrdenTrabajo $orden, ItemOT $item, GuardarItemOT $guardar): RedirectResponse
    {
        abort_unless($item->orden_id === $orden->id, 404);
        $guardar->handle($orden, $request->validated(), $request->user(), $item);

        return back();
    }

    public function quitarItem(OrdenTrabajo $orden, ItemOT $item, GuardarItemOT $guardar): RedirectResponse
    {
        $this->authorize('update', $orden);
        abort_unless($item->orden_id === $orden->id, 404);
        $guardar->quitar($orden, $item, request()->user());

        return back();
    }

    public function marcarItem(Request $request, OrdenTrabajo $orden, ItemOT $item, GuardarItemOT $guardar): RedirectResponse
    {
        $this->authorize('update', $orden);
        abort_unless($item->orden_id === $orden->id, 404);
        $guardar->marcar($orden, $item, $request->validate([
            'estado' => ['required', 'string'],
            'motivo_no_realizado' => ['nullable', 'string', 'max:500'],
        ]));

        return back();
    }

    public function evidencia(GuardarEvidenciaOrdenRequest $request, OrdenTrabajo $orden, GuardarEvidenciaOT $guardar): RedirectResponse
    {
        $guardar->handle(
            $orden,
            $request->archivos(),
            MomentoEvidencia::from((string) $request->validated('momento')),
            isset($request->validated()['item_id']) ? (int) $request->validated('item_id') : null,
            $request->validated('nota') ?? null,
        );

        return back();
    }

    public function archivarEvidencia(
        OrdenTrabajo $orden,
        EvidenciaOT $evidencia,
        ArchivarEvidenciaOT $archivar,
    ): RedirectResponse {
        $this->authorize('update', $orden);
        abort_unless($evidencia->orden_id === $orden->id, 404);
        $archivar->handle($orden, $evidencia);

        return back();
    }

    public function participacion(Request $request, OrdenTrabajo $orden, GuardarParticipacionOT $guardar): RedirectResponse
    {
        $this->authorize('update', $orden);
        $datos = $request->validate([
            'trabajador_id' => ['required', 'integer', 'exists:trabajadores,id'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
            'horas' => ['nullable', 'numeric'],
            'notas' => ['nullable', 'string', 'max:500'],
        ]);
        $guardar->handle($orden, $datos);

        return back();
    }
}
