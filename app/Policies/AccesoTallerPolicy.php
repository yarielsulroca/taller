<?php

namespace App\Policies;

use App\Domain\Roles\Rol;
use App\Models\User;

class AccesoTallerPolicy
{
    public function verImportes(User $user): bool
    {
        return $user->puedeVerImportes();
    }

    public function accederContabilidad(User $user): bool
    {
        return ! $user->esSoloMecanico();
    }

    public function accederAdministracion(User $user): bool
    {
        return $user->puede(Rol::Admin, Rol::Administracion);
    }
}
