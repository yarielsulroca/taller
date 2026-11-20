<?php

namespace App\Actions\Maestros;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Roles\Rol;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ArchivarTrabajador
{
    public function handle(Trabajador $trabajador): void
    {
        DB::transaction(function () use ($trabajador): void {
            $usuario = $trabajador->usuario;

            if ($usuario !== null && $usuario->puede(Rol::Admin)) {
                $otros = User::query()
                    ->whereKeyNot($usuario->id)
                    ->get()
                    ->contains(fn (User $otro) => $otro->puede(Rol::Admin));

                if (! $otros) {
                    throw ExcepcionDeDominio::de(
                        CodigoError::UltimoAdmin,
                        'No se puede archivar al último administrador.',
                    );
                }

                $usuario->roles = [];
                $usuario->save();
            } elseif ($usuario !== null) {
                $usuario->roles = [];
                $usuario->save();
            }

            $trabajador->archivar();
        });
    }
}
