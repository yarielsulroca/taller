<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\Cliente;
use App\Models\User;

class ClientePolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->esSoloMecanico();
    }

    public function view(User $user, Cliente $cliente): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return Permisos::gestionarClientes($user->rolesDeTaller());
    }

    public function update(User $user, Cliente $cliente): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Cliente $cliente): bool
    {
        return $this->create($user);
    }
}
