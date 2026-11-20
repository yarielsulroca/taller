<?php

namespace App\Actions\Auditoria;

use App\Domain\Auditoria\AccionAuditoria;
use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Append-only. Si falla el insert, la operación de negocio no se rompe (pack original).
 */
final class RegistrarAuditoria
{
    /**
     * @param  array<string, mixed>|null  $antes
     * @param  array<string, mixed>|null  $despues
     * @param  array{
     *     metodo?: string|null,
     *     ruta?: string|null,
     *     status_http?: int|null,
     *     duracion_ms?: int|null,
     * }  $http
     */
    public function handle(
        AccionAuditoria $accion,
        string $entidad,
        ?int $entidadId = null,
        ?array $antes = null,
        ?array $despues = null,
        ?string $motivo = null,
        ?User $usuario = null,
        array $http = [],
    ): void {
        try {
            if (! $usuario instanceof User) {
                $autenticado = Auth::user();
                $usuario = $autenticado instanceof User ? $autenticado : null;
            }

            Auditoria::query()->create([
                'usuario_id' => $usuario?->id,
                'roles' => $usuario !== null
                    ? array_map(fn ($rol) => $rol->value, $usuario->rolesDeTaller())
                    : null,
                'accion' => $accion,
                'entidad' => $entidad,
                'entidad_id' => $entidadId,
                'datos_antes' => $antes,
                'datos_despues' => $despues,
                'motivo' => $motivo !== null && trim($motivo) !== '' ? trim($motivo) : null,
                'metodo' => $http['metodo'] ?? null,
                'ruta' => $http['ruta'] ?? null,
                'status_http' => $http['status_http'] ?? null,
                'duracion_ms' => $http['duracion_ms'] ?? null,
                'created_at' => now(),
            ]);
        } catch (Throwable $excepcion) {
            report($excepcion);
        }
    }
}
