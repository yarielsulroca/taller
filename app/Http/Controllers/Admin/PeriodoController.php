<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Periodos\CerrarPeriodo;
use App\Actions\Periodos\ReabrirPeriodo;
use App\Domain\Roles\Permisos;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CerrarPeriodoRequest;
use App\Models\PeriodoCerrado;
use App\Models\User;
use App\Support\OpcionesMaestros;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PeriodoController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless(Permisos::cerrarPeriodo($request->user()?->rolesDeTaller() ?? []), 403);

        $taller = $request->integer('taller') ?: null;
        $soloVigentes = ! $request->boolean('todos');

        $listado = PeriodoCerrado::query()
            ->with(['taller', 'cerradoPor', 'reabiertoPor'])
            ->when($taller !== null, fn ($consulta) => $consulta->where('taller_id', $taller))
            ->when($soloVigentes, fn ($consulta) => $consulta->vigentes())
            ->orderByDesc('hasta')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (PeriodoCerrado $periodo): array => [
                'id' => $periodo->id,
                'taller_id' => $periodo->taller_id,
                'taller_nombre' => $periodo->taller->razon_social,
                'desde' => $periodo->desde->toDateString(),
                'hasta' => $periodo->hasta->toDateString(),
                'cerrado_por' => $periodo->cerradoPor->name,
                'cerrado_en' => $periodo->cerrado_en->toDateTimeString(),
                'motivo' => $periodo->motivo,
                'vigente' => $periodo->estaVigente(),
                'reabierto_por' => $periodo->reabiertoPor?->name,
                'reabierto_en' => $periodo->reabierto_en?->toDateTimeString(),
            ]);

        return Inertia::render('admin/periodos/index', [
            'listado' => $listado,
            'filtros' => [
                'taller' => $taller,
                'todos' => ! $soloVigentes,
            ],
            'opciones' => OpcionesMaestros::todas(),
        ]);
    }

    public function store(CerrarPeriodoRequest $request, CerrarPeriodo $cerrar): RedirectResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);

        $resultado = $cerrar->handle([
            'taller_id' => (int) $request->validated('taller_id'),
            'desde' => (string) $request->validated('desde'),
            'hasta' => (string) $request->validated('hasta'),
            'motivo' => $request->validated('motivo'),
        ], $usuario);

        $mensaje = $resultado['pendientes'] > 0
            ? sprintf(
                'Período cerrado. Había %d movimiento(s) pendiente(s) en el rango.',
                $resultado['pendientes'],
            )
            : 'Período cerrado.';

        return to_route('admin.periodos', ['taller' => $resultado['periodo']->taller_id])
            ->with('success', $mensaje);
    }

    public function reabrir(Request $request, PeriodoCerrado $periodo, ReabrirPeriodo $reabrir): RedirectResponse
    {
        abort_unless(Permisos::cerrarPeriodo($request->user()?->rolesDeTaller() ?? []), 403);
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);

        $request->validate([
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);

        $reabrir->handle($periodo, $usuario, $request->string('motivo')->toString());

        return to_route('admin.periodos', ['taller' => $periodo->taller_id, 'todos' => 1])
            ->with('success', 'Período reabierto.');
    }
}
