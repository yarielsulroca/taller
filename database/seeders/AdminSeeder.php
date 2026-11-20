<?php

namespace Database\Seeders;

use App\Domain\Roles\Rol;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Usuarios de prueba por rol. Misma clave: cambiar123.
     *
     * @var list<array{name: string, email: string, roles: list<string>, trabajador?: bool}>
     */
    private const USUARIOS = [
        [
            'name' => 'Administrador',
            'email' => 'admin@taller.com.ar',
            'roles' => [Rol::Admin->value],
        ],
        [
            'name' => 'Administración',
            'email' => 'administracion@taller.com.ar',
            'roles' => [Rol::Administracion->value],
        ],
        [
            'name' => 'Jefe de taller',
            'email' => 'jefe@taller.com.ar',
            'roles' => [Rol::JefeTaller->value],
        ],
        [
            'name' => 'Mecánico',
            'email' => 'mecanico@taller.com.ar',
            'roles' => [Rol::Mecanico->value],
            'trabajador' => true,
        ],
        [
            'name' => 'Recepción',
            'email' => 'recepcion@taller.com.ar',
            'roles' => [Rol::Recepcion->value],
        ],
    ];

    public function run(): void
    {
        foreach (self::USUARIOS as $datos) {
            $usuario = User::query()->where('email', $datos['email'])->first();

            $trabajadorId = $usuario?->trabajador_id;

            if (($datos['trabajador'] ?? false) && $trabajadorId === null) {
                $trabajadorId = Trabajador::query()->create([
                    'nombre' => $datos['name'],
                    'tipo_remuneracion' => 'jornal',
                    'valor_hora_centavos' => 5_000_00,
                    'periodicidad_pago' => 'por_jornal',
                ])->id;
            }

            if ($usuario === null) {
                $usuario = User::factory()->create([
                    'name' => $datos['name'],
                    'email' => $datos['email'],
                    'password' => 'cambiar123',
                    'email_verified_at' => now(),
                    'roles' => $datos['roles'],
                    'trabajador_id' => $trabajadorId,
                ]);
            } else {
                $usuario->forceFill([
                    'name' => $datos['name'],
                    'password' => 'cambiar123',
                    'email_verified_at' => $usuario->email_verified_at ?? now(),
                    'roles' => $datos['roles'],
                    'trabajador_id' => $trabajadorId,
                ])->save();
            }
        }
    }
}
