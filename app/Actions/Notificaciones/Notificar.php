<?php

namespace App\Actions\Notificaciones;

use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Roles\Rol;
use App\Models\Notificacion;
use RuntimeException;
use Throwable;

final class Notificar
{
    /**
     * Emite el aviso a todos los roles de la matriz del tipo.
     */
    public function aDestinatarios(
        TipoNotificacion $tipo,
        string $mensaje,
        ?string $referenciaTipo = null,
        ?int $referenciaId = null,
        ?int $usuarioId = null,
    ): void {
        foreach ($tipo->rolesDestino() as $rol) {
            $this->handle($tipo, $mensaje, $rol, $referenciaTipo, $referenciaId, $usuarioId);
        }
    }

    /**
     * Re-lanza el aviso a todos los roles de la matriz (RN-123).
     */
    public function relanzarADestinatarios(
        TipoNotificacion $tipo,
        string $mensaje,
        string $referenciaTipo,
        int $referenciaId,
        ?string $severidad = null,
    ): void {
        foreach ($tipo->rolesDestino() as $rol) {
            $this->relanzar($tipo, $mensaje, $rol, $referenciaTipo, $referenciaId, $severidad);
        }
    }

    public function handle(
        TipoNotificacion $tipo,
        string $mensaje,
        Rol $rolDestino,
        ?string $referenciaTipo = null,
        ?int $referenciaId = null,
        ?int $usuarioId = null,
    ): void {
        try {
            if (! $this->asegurarRolPermitido($tipo, $rolDestino)) {
                return;
            }

            $existe = Notificacion::query()
                ->where('tipo', $tipo->value)
                ->where('referencia_tipo', $referenciaTipo)
                ->where('referencia_id', $referenciaId)
                ->where('rol_destino', $rolDestino->value)
                ->when(
                    $usuarioId === null,
                    fn ($consulta) => $consulta->whereNull('usuario_id'),
                    fn ($consulta) => $consulta->where('usuario_id', $usuarioId),
                )
                ->exists();

            if ($existe) {
                return;
            }

            $this->crear($tipo, $mensaje, $rolDestino, $referenciaTipo, $referenciaId, $usuarioId, $tipo->severidad());
        } catch (Throwable $excepcion) {
            report($excepcion);
        }
    }

    /**
     * Vuelve a lanzar el aviso: da por leídos los anteriores de la misma referencia y crea uno nuevo (RN-123).
     */
    public function relanzar(
        TipoNotificacion $tipo,
        string $mensaje,
        Rol $rolDestino,
        string $referenciaTipo,
        int $referenciaId,
        ?string $severidad = null,
    ): void {
        try {
            if (! $this->asegurarRolPermitido($tipo, $rolDestino)) {
                return;
            }

            Notificacion::query()
                ->where('tipo', $tipo->value)
                ->where('referencia_tipo', $referenciaTipo)
                ->where('referencia_id', $referenciaId)
                ->where('rol_destino', $rolDestino->value)
                ->where('leida', false)
                ->update(['leida' => true, 'leida_en' => now()]);

            $this->crear($tipo, $mensaje, $rolDestino, $referenciaTipo, $referenciaId, null, $severidad ?? $tipo->severidad());
        } catch (Throwable $excepcion) {
            report($excepcion);
        }
    }

    /**
     * Da por leídos todos los avisos de un tipo sobre una referencia (al resolverse lo que avisaban).
     */
    public function apagar(TipoNotificacion $tipo, string $referenciaTipo, int $referenciaId): void
    {
        Notificacion::query()
            ->where('tipo', $tipo->value)
            ->where('referencia_tipo', $referenciaTipo)
            ->where('referencia_id', $referenciaId)
            ->where('leida', false)
            ->update(['leida' => true, 'leida_en' => now()]);
    }

    private function asegurarRolPermitido(TipoNotificacion $tipo, Rol $rolDestino): bool
    {
        if ($tipo->admiteRol($rolDestino)) {
            return true;
        }

        report(new RuntimeException(
            "Aviso {$tipo->value} no admite el rol {$rolDestino->value}.",
        ));

        return false;
    }

    private function crear(
        TipoNotificacion $tipo,
        string $mensaje,
        Rol $rolDestino,
        ?string $referenciaTipo,
        ?int $referenciaId,
        ?int $usuarioId,
        string $severidad,
    ): void {
        Notificacion::query()->create([
            'tipo' => $tipo,
            'titulo' => $tipo->titulo(),
            'mensaje' => $mensaje,
            'severidad' => $severidad,
            'referencia_tipo' => $referenciaTipo,
            'referencia_id' => $referenciaId,
            'rol_destino' => $rolDestino->value,
            'usuario_id' => $usuarioId,
        ]);
    }
}
