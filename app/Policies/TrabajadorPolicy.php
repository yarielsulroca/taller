<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\Trabajador;
use App\Models\User;

class TrabajadorPolicy
{
    public function viewAny(User $user): bool
    {
        return Permisos::accederAdministracion($user->rolesDeTaller());
    }

    public function view(User $user, Trabajador $trabajador): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return Permisos::gestionarTrabajadores($user->rolesDeTaller());
    }

    public function update(User $user, Trabajador $trabajador): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Trabajador $trabajador): bool
    {
        return $this->create($user);
    }
}
