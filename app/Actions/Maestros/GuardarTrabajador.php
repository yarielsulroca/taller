<?php

namespace App\Actions\Maestros;

use App\Domain\Dinero;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Personal\PeriodicidadPago;
use App\Domain\Personal\TipoRemuneracion;
use App\Domain\Roles\Rol;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class GuardarTrabajador
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos, ?Trabajador $trabajador = null): Trabajador
    {
        return DB::transaction(function () use ($datos, $trabajador): Trabajador {
            $tipo = TipoRemuneracion::from((string) $datos['tipo_remuneracion']);
            $periodicidad = PeriodicidadPago::from((string) $datos['periodicidad_pago']);

            $trabajador ??= new Trabajador;
            $trabajador->fill([
                'nombre' => trim((string) $datos['nombre']),
                'tipo_remuneracion' => $tipo,
                'periodicidad_pago' => $periodicidad,
                'monto_periodo_centavos' => $tipo === TipoRemuneracion::Sueldo
                    ? Dinero::de((string) $datos['monto_periodo'])->centavos()
                    : null,
                'valor_hora_centavos' => $tipo === TipoRemuneracion::Jornal
                    ? Dinero::de((string) $datos['valor_hora'])->centavos()
                    : null,
                'porcentaje_comision' => $tipo === TipoRemuneracion::Comision
                    ? $datos['porcentaje_comision']
                    : null,
            ]);
            $trabajador->save();

            $this->sincronizarAcceso($trabajador, $datos);

            return $trabajador->fresh(['usuario']) ?? $trabajador;
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function sincronizarAcceso(Trabajador $trabajador, array $datos): void
    {
        $puedeEntrar = filter_var($datos['puede_entrar'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $usuario = $trabajador->usuario;

        if (! $puedeEntrar) {
            if ($usuario !== null) {
                $this->protegerUltimoAdmin($usuario, []);
                $usuario->roles = [];
                $usuario->save();
            }

            return;
        }

        $email = strtolower(trim((string) ($datos['email'] ?? '')));
        $roles = $this->rolesValidos($datos['roles'] ?? []);

        if ($email === '' || $roles === []) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'Para entrar al sistema hace falta email y al menos un rol.',
            );
        }

        $existente = User::query()->where('email', $email)->first();

        if ($existente !== null && $existente->trabajador_id !== null && $existente->trabajador_id !== $trabajador->id) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'Ese email ya está asociado a otro trabajador.',
            );
        }

        if ($existente !== null && $existente->trabajador_id === null) {
            $usuario = $existente;
            $usuario->trabajador_id = $trabajador->id;
        }

        $usuario ??= new User;
        $this->protegerUltimoAdmin($usuario->exists ? $usuario : null, $roles);

        $usuario->name = $trabajador->nombre;
        $usuario->email = $email;
        $usuario->trabajador_id = $trabajador->id;
        $usuario->roles = $roles;

        $password = $datos['password'] ?? null;

        if (is_string($password) && $password !== '') {
            $usuario->password = $password;
        } elseif (! $usuario->exists) {
            $usuario->password = Str::password(16);
        }

        if ($usuario->email_verified_at === null) {
            $usuario->email_verified_at = now();
        }

        $usuario->save();
    }

    /**
     * @return list<string>
     */
    private function rolesValidos(mixed $roles): array
    {
        if (! is_array($roles)) {
            return [];
        }

        $validos = [];

        foreach ($roles as $rol) {
            if (! is_string($rol)) {
                continue;
            }

            $convertido = Rol::tryFrom($rol);

            if ($convertido instanceof Rol) {
                $validos[] = $convertido->value;
            }
        }

        return array_values(array_unique($validos));
    }

    /**
     * @param  list<string>  $rolesNuevos
     */
    private function protegerUltimoAdmin(?User $usuario, array $rolesNuevos): void
    {
        if ($usuario === null || ! $usuario->puede(Rol::Admin)) {
            return;
        }

        if (in_array(Rol::Admin->value, $rolesNuevos, true)) {
            return;
        }

        $otros = User::query()
            ->whereKeyNot($usuario->id)
            ->get()
            ->contains(fn (User $otro) => $otro->puede(Rol::Admin));

        if (! $otros) {
            throw ExcepcionDeDominio::de(
                CodigoError::UltimoAdmin,
                'No se puede quitar el último administrador.',
            );
        }
    }
}
