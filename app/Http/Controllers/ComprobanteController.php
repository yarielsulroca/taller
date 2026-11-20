<?php

namespace App\Http\Controllers;

use App\Actions\Economia\RegistrarComprobante;
use App\Actions\Ocr\LeerComprobanteOcr;
use App\Http\Requests\Economia\GuardarComprobanteRequest;
use App\Http\Requests\Economia\ListarEconomicoRequest;
use App\Http\Requests\Ocr\LeerComprobanteRequest;
use App\Models\Comprobante;
use App\Models\PuntoVenta;
use App\Models\Taller;
use App\Support\EconomiaVista;
use App\Support\OpcionesMaestros;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class ComprobanteController extends Controller
{
    public function index(ListarEconomicoRequest $request): Response
    {
        $this->authorize('viewAny', Comprobante::class);

        $q = $request->q();
        $taller = $request->integer('taller') ?: null;
        $estado = $request->string('estado')->toString();
        $desde = $request->date('desde');
        $hasta = $request->date('hasta');

        $listado = Comprobante::query()
            ->with('taller')
            ->when($q !== '', fn ($consulta) => $consulta->coinciden($q))
            ->when($taller !== null, fn ($consulta) => $consulta->where('taller_id', $taller))
            ->when($estado !== '', fn ($consulta) => $consulta->where('estado', $estado))
            ->when($desde !== null, fn ($consulta) => $consulta->whereDate('fecha', '>=', $desde))
            ->when($hasta !== null, fn ($consulta) => $consulta->whereDate('fecha', '<=', $hasta))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Comprobante $comprobante) => EconomiaVista::comprobante($comprobante));

        return Inertia::render('facturacion/index', [
            'listado' => $listado,
            'filtros' => [
                'q' => $q,
                'estado' => $estado,
                'taller' => $taller,
                'desde' => $desde?->toDateString(),
                'hasta' => $hasta?->toDateString(),
            ],
            'opciones' => OpcionesMaestros::todas(),
            'puedeCrear' => $request->user()?->can('create', Comprobante::class) ?? false,
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Comprobante::class);

        $tallerId = $request->integer('taller') ?: null;
        $taller = $tallerId !== null
            ? Taller::query()->activos()->find($tallerId)
            : null;

        return Inertia::render('facturacion/formulario', [
            'opciones' => OpcionesMaestros::todas(),
            'emisor' => $taller instanceof Taller ? [
                'id' => $taller->id,
                'razon_social' => $taller->razon_social,
                'cuit' => $taller->cuit,
                'cond_iva' => $taller->cond_iva->value,
                'puntos_venta' => $taller->puntosVenta()
                    ->activos()
                    ->orderBy('numero')
                    ->get()
                    ->map(fn (PuntoVenta $punto): array => $punto->vista())
                    ->values()
                    ->all(),
            ] : null,
        ]);
    }

    public function store(GuardarComprobanteRequest $request, RegistrarComprobante $registrar): RedirectResponse
    {
        $registrar->handle($request->validated());

        return to_route('facturacion.index');
    }

    public function ocr(LeerComprobanteRequest $request, LeerComprobanteOcr $leer): JsonResponse
    {
        $archivo = $request->file('archivo');
        abort_unless($archivo instanceof UploadedFile, 422);

        return response()->json($leer->handle(
            $archivo,
            $request->integer('taller_id') ?: $request->integer('taller') ?: null,
        ));
    }
}
