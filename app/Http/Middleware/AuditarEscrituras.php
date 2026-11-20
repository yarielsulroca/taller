<?php

namespace App\Http\Middleware;

use App\Actions\Auditoria\RegistrarAuditoria;
use App\Domain\Auditoria\AccionAuditoria;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pack de auditoría de operaciones: toda escritura HTTP (POST/PUT/PATCH/DELETE).
 * Las lecturas no se auditan. Si el registro falla, la respuesta no se altera.
 */
final class AuditarEscrituras
{
    public function __construct(private RegistrarAuditoria $auditoria) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        // El chequeo de cumplimiento y el stream SSE no aportan trazabilidad útil.
        if ($request->routeIs('notificaciones.chequear', 'notificaciones.stream', 'texto.*', 'buscar')) {
            return $next($request);
        }

        $inicio = hrtime(true);
        $response = $next($request);
        $duracion = (int) ((hrtime(true) - $inicio) / 1_000_000);

        $usuario = $request->user();

        if (! $usuario instanceof User) {
            return $response;
        }

        $nombreRuta = $request->route()?->getName();
        $ruta = $nombreRuta ?? $request->path();
        $entidad = $nombreRuta !== null ? explode('.', $nombreRuta)[0] : 'http';
        $entidadId = null;

        foreach ($request->route()?->parameters() ?? [] as $parametro) {
            if (is_object($parametro) && isset($parametro->id) && is_numeric($parametro->id)) {
                $entidadId = (int) $parametro->id;
                break;
            }
        }

        $this->auditoria->handle(
            AccionAuditoria::HttpEscritura,
            $entidad,
            $entidadId,
            null,
            [
                'query' => $request->query(),
            ],
            null,
            $usuario,
            [
                'metodo' => strtoupper($request->method()),
                'ruta' => $ruta,
                'status_http' => $response->getStatusCode(),
                'duracion_ms' => $duracion,
            ],
        );

        return $response;
    }
}
