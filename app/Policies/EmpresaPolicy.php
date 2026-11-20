<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\Empresa;
use App\Models\User;

class EmpresaPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->esSoloMecanico();
    }

    public function view(User $user, Empresa $empresa): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return Permisos::gestionarClientes($user->rolesDeTaller());
    }

    public function update(User $user, Empresa $empresa): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Empresa $empresa): bool
    {
        return $this->create($user);
    }
}
