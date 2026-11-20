<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\Proveedor;
use App\Models\User;

class ProveedorPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->esSoloMecanico();
    }

    public function view(User $user, Proveedor $proveedor): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return Permisos::gestionarProveedores($user->rolesDeTaller());
    }

    public function update(User $user, Proveedor $proveedor): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Proveedor $proveedor): bool
    {
        return $this->create($user);
    }
}
