<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\Compra;
use App\Models\User;

class CompraPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->esSoloMecanico();
    }

    public function view(User $user, Compra $compra): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return Permisos::gestionarEconomico($user->rolesDeTaller());
    }
}
