<?php

namespace App\Http\Middleware;

use App\Domain\Roles\Rol;
use App\Models\Notificacion;
use App\Models\Taller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $roles = $user?->rolesDeTaller() ?? [];

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'roles' => array_map(fn (Rol $rol) => $rol->value, $roles),
            'puedeVerImportes' => $user?->puedeVerImportes() ?? false,
            'esSoloMecanico' => $user?->esSoloMecanico() ?? false,
            'talleres' => fn () => $user
                ? Taller::query()
                    ->activos()
                    ->orderBy('razon_social')
                    ->get(['id', 'razon_social', 'cuit', 'cond_iva', 'logo_path'])
                    ->map(fn (Taller $taller) => [
                        'id' => $taller->id,
                        'razon_social' => $taller->razon_social,
                        'cuit' => $taller->cuit,
                        'cond_iva' => $taller->cond_iva->value,
                        'logo_url' => $taller->logoUrl(),
                    ])
                    ->values()
                    ->all()
                : [],
            'tallerElegido' => $request->filled('taller') ? $request->integer('taller') : null,
            'notificacionesNoLeidas' => fn () => $user instanceof User
                ? Notificacion::query()->visiblesPara($user)->where('leida', false)->count()
                : 0,
            'flash' => [
                'error' => $request->session()->get('error'),
                'success' => $request->session()->get('success'),
            ],
        ];
    }
}
