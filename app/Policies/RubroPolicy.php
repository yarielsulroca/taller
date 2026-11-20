<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\Rubro;
use App\Models\User;

class RubroPolicy
{
    public function viewAny(User $user): bool
    {
        return Permisos::gestionarCatalogos($user->rolesDeTaller());
    }

    public function view(User $user, Rubro $rubro): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Rubro $rubro): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Rubro $rubro): bool
    {
        return $this->viewAny($user);
    }
}
