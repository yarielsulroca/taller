<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\GastoFijo;
use App\Models\User;

class GastoFijoPolicy
{
    public function viewAny(User $user): bool
    {
        return Permisos::accederContabilidad($user->rolesDeTaller());
    }

    public function create(User $user): bool
    {
        return Permisos::gestionarVencimientos($user->rolesDeTaller());
    }

    public function update(User $user, GastoFijo $gastoFijo): bool
    {
        return $this->create($user);
    }

    public function archivar(User $user, GastoFijo $gastoFijo): bool
    {
        return $this->create($user);
    }
}
