<?php

namespace App\Http\Controllers;

use App\Actions\Vencimientos\ResolverVencimiento;
use App\Domain\Vencimientos\EstadoVencimiento;
use App\Http\Requests\Economia\ListarEconomicoRequest;
use App\Http\Requests\Vencimientos\ResolverVencimientoRequest;
use App\Models\GastoFijo;
use App\Models\Rubro;
use App\Models\User;
use App\Models\Vencimiento;
use App\Support\OpcionesMaestros;
use App\Support\VencimientoVista;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class VencimientoController extends Controller
{
    public function index(ListarEconomicoRequest $request): Response
    {
        $this->authorize('viewAny', Vencimiento::class);

        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);

        $q = $request->q();
        $taller = $request->tallerId();
        $pestania = in_array($request->string('pestania')->toString(), ['pendientes', 'resueltos', 'gastos'], true)
            ? $request->string('pestania')->toString()
            : 'pendientes';

        $pendientes = Vencimiento::query()
            ->with(['taller', 'trabajador', 'gastoFijo', 'movimiento'])
            ->where('estado', EstadoVencimiento::Pendiente->value)
            ->when($taller !== null, fn ($consulta) => $consulta->where('taller_id', $taller))
            ->when($q !== '' && $pestania === 'pendientes', fn ($consulta) => $consulta->coinciden($q))
            ->orderBy('fecha_vencimiento')
            ->orderBy('id')
            ->get()
            ->map(fn (Vencimiento $vencimiento) => VencimientoVista::vencimiento($vencimiento))
            ->all();

        $resueltos = Vencimiento::query()
            ->with(['taller', 'trabajador', 'gastoFijo', 'movimiento'])
            ->where('estado', '!=', EstadoVencimiento::Pendiente->value)
            ->when($taller !== null, fn ($consulta) => $consulta->where('taller_id', $taller))
            ->when($q !== '' && $pestania === 'resueltos', fn ($consulta) => $consulta->coinciden($q))
            ->orderByDesc('resuelto_en')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'pagina')
            ->withQueryString()
            ->through(fn (Vencimiento $vencimiento) => VencimientoVista::vencimiento($vencimiento));

        $gastos = GastoFijo::query()
            ->with(['taller', 'rubro'])
            ->activos()
            ->when($taller !== null, fn ($consulta) => $consulta->where('taller_id', $taller))
            ->when($q !== '' && $pestania === 'gastos', fn ($consulta) => $consulta->coinciden($q))
            ->orderBy('concepto')
            ->get()
            ->map(fn (GastoFijo $gasto) => VencimientoVista::gastoFijo($gasto))
            ->all();

        return Inertia::render('vencimientos/index', [
            'pendientes' => $pendientes,
            'resueltos' => $resueltos,
            'gastosFijos' => $gastos,
            'filtros' => [
                'q' => $q,
                'taller' => $taller,
                'pestania' => $pestania,
                'destacar' => $request->integer('destacar') ?: null,
            ],
            'opciones' => OpcionesMaestros::todas(),
            'rubros' => Rubro::query()
                ->activos()
                ->orderBy('nombre')
                ->get(['id', 'nombre'])
                ->map(fn (Rubro $rubro): array => ['value' => (string) $rubro->id, 'label' => $rubro->nombre])
                ->all(),
            'puedeResolver' => $usuario->can('create', GastoFijo::class),
        ]);
    }

    public function pagar(ResolverVencimientoRequest $request, Vencimiento $vencimiento, ResolverVencimiento $resolver): RedirectResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);

        $resolver->pagar($vencimiento, $request->validated(), $usuario);

        return to_route('vencimientos.index', $this->volverA($request));
    }

    public function omitir(ResolverVencimientoRequest $request, Vencimiento $vencimiento, ResolverVencimiento $resolver): RedirectResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);

        $resolver->omitir($vencimiento, (string) $request->validated('motivo'), $usuario);

        return to_route('vencimientos.index', $this->volverA($request));
    }

    /**
     * @return array<string, mixed>
     */
    private function volverA(ResolverVencimientoRequest $request): array
    {
        $taller = $request->integer('taller');

        return $taller > 0 ? ['taller' => $taller] : [];
    }
}
