<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auditoria\AccionAuditoria;
use App\Domain\Roles\Permisos;
use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Support\OpcionesMaestros;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditoriaController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless(Permisos::verAuditoria($request->user()?->rolesDeTaller() ?? []), 403);

        $q = trim((string) $request->input('q', ''));
        $accion = trim((string) $request->input('accion', ''));
        $entidad = trim((string) $request->input('entidad', ''));
        $desde = $request->date('desde');
        $hasta = $request->date('hasta');

        $listado = Auditoria::query()
            ->with('usuario')
            ->when($accion !== '', fn ($consulta) => $consulta->where('accion', $accion))
            ->when($entidad !== '', fn ($consulta) => $consulta->where('entidad', 'like', $entidad.'%'))
            ->when($desde !== null, fn ($consulta) => $consulta->whereDate('created_at', '>=', $desde))
            ->when($hasta !== null, fn ($consulta) => $consulta->whereDate('created_at', '<=', $hasta))
            ->when($q !== '', function ($consulta) use ($q): void {
                $consulta->where(function ($grupo) use ($q): void {
                    $grupo->where('entidad', 'like', '%'.$q.'%')
                        ->orWhere('ruta', 'like', '%'.$q.'%')
                        ->orWhere('motivo', 'like', '%'.$q.'%')
                        ->orWhereHas('usuario', function ($usuario) use ($q): void {
                            $usuario->where('name', 'like', '%'.$q.'%')
                                ->orWhere('email', 'like', '%'.$q.'%');
                        });
                });
            })
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Auditoria $fila) => $fila->vista());

        return Inertia::render('admin/auditoria/index', [
            'listado' => $listado,
            'filtros' => [
                'q' => $q,
                'accion' => $accion,
                'entidad' => $entidad,
                'desde' => $desde?->toDateString(),
                'hasta' => $hasta?->toDateString(),
            ],
            'opciones' => [
                ...OpcionesMaestros::todas(),
                'accion_auditoria' => OpcionesMaestros::deEnum(AccionAuditoria::class),
            ],
        ]);
    }
}
