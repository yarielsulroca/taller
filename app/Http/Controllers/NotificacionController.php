<?php

namespace App\Http\Controllers;

use App\Actions\Notificaciones\ChequearCumplimiento;
use App\Domain\Roles\Permisos;
use App\Models\Notificacion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NotificacionController extends Controller
{
    public function index(Request $request): Response
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);

        $soloNoLeidas = $request->boolean('no_leidas');
        $q = trim((string) $request->input('q', ''));

        $listado = Notificacion::query()
            ->visiblesPara($usuario)
            ->enBandeja()
            ->when($soloNoLeidas, fn ($consulta) => $consulta->where('leida', false))
            ->when($q !== '', function ($consulta) use ($q): void {
                $consulta->where(function ($grupo) use ($q): void {
                    $grupo->where('titulo', 'like', '%'.$q.'%')
                        ->orWhere('mensaje', 'like', '%'.$q.'%');
                });
            })
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (Notificacion $aviso) => $aviso->vista())
            ->all();

        return Inertia::render('notificaciones/index', [
            'listado' => $listado,
            'filtros' => [
                'no_leidas' => $soloNoLeidas,
                'q' => $q,
            ],
        ]);
    }

    public function contador(Request $request): JsonResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);

        return response()->json([
            'no_leidas' => Notificacion::query()->visiblesPara($usuario)->where('leida', false)->count(),
        ]);
    }

    public function leer(Request $request, Notificacion $notificacion): JsonResponse|RedirectResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);
        abort_unless(
            Notificacion::query()->visiblesPara($usuario)->whereKey($notificacion->id)->exists(),
            403,
        );

        $notificacion->forceFill([
            'leida' => true,
            'leida_en' => now(),
        ])->save();

        if ($request->header('X-Inertia')) {
            return back();
        }

        return response()->json(['ok' => true]);
    }

    public function stream(Request $request): StreamedResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 401);

        $ultimoId = max(0, (int) $request->query('desde', 0));

        if ($ultimoId === 0) {
            $ultimoId = (int) Notificacion::query()->visiblesPara($usuario)->max('id');
        }

        // Liberar sesión: si el stream retiene el lock, la búsqueda en tablet se congela.
        $request->session()->save();

        // Una pasada y cierra: `php artisan serve` es un solo hilo.
        // El EventSource del cliente se reconecta solo (~cada 1–2 s).
        return response()->stream(function () use ($usuario, $ultimoId): void {
            $nuevas = Notificacion::query()
                ->visiblesPara($usuario)
                ->enBandeja()
                ->where('id', '>', $ultimoId)
                ->orderBy('id')
                ->get();

            $actual = $ultimoId;

            foreach ($nuevas as $aviso) {
                $actual = $aviso->id;
                echo 'event: notificacion'."\n";
                echo 'data: '.json_encode($aviso->vista(), JSON_UNESCAPED_UNICODE)."\n\n";
            }

            echo 'event: ping'."\n";
            echo 'data: '.json_encode(['ultimo_id' => $actual], JSON_UNESCAPED_UNICODE)."\n\n";

            if (ob_get_level() > 0) {
                ob_flush();
            }

            flush();
        }, 200, [
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'close',
        ]);
    }

    public function chequear(Request $request, ChequearCumplimiento $chequear): JsonResponse
    {
        abort_unless(Permisos::accederAdministracion($request->user()?->rolesDeTaller() ?? []), 403);

        return response()->json([
            'revisados' => $chequear->handle(),
        ]);
    }
}
