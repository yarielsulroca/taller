<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictMecanicoPuro
{
    /**
     * @var list<string>
     */
    private const PREFIJOS_PERMITIDOS = [
        'ordenes.',
        'vehiculos.',
        'password.',
        'user-password.',
        'verification.',
        'texto.',
        'notificaciones.',
    ];

    /**
     * @var list<string>
     */
    private const NOMBRES_PERMITIDOS = [
        'buscar',
        'logout',
        'home',
        'login',
        'storage.local',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->esSoloMecanico()) {
            return $next($request);
        }

        $nombre = $request->route()?->getName() ?? '';

        abort_unless($this->permite($nombre), 403);

        return $next($request);
    }

    private function permite(string $nombre): bool
    {
        if (in_array($nombre, self::NOMBRES_PERMITIDOS, true)) {
            return true;
        }

        foreach (self::PREFIJOS_PERMITIDOS as $prefijo) {
            if (str_starts_with($nombre, $prefijo)) {
                return true;
            }
        }

        return false;
    }
}
