<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\Taller;
use App\Models\User;

class TallerPolicy
{
    public function viewAny(User $user): bool
    {
        return Permisos::accederAdministracion($user->rolesDeTaller());
    }

    public function view(User $user, Taller $taller): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Taller $taller): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Taller $taller): bool
    {
        return $this->viewAny($user);
    }
}
