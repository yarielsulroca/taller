<?php

namespace Database\Factories;

use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Roles\Rol;
use App\Models\Notificacion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notificacion>
 */
class NotificacionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tipo = TipoNotificacion::OtSinAsignar;

        return [
            'tipo' => $tipo,
            'titulo' => $tipo->titulo(),
            'mensaje' => 'La orden OT-2610-0001 no tiene mecánico asignado.',
            'severidad' => $tipo->severidad(),
            'referencia_tipo' => 'orden',
            'referencia_id' => 1,
            'rol_destino' => Rol::Admin->value,
            'usuario_id' => null,
            'leida' => false,
        ];
    }
}
