<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\User;
use App\Models\Vehiculo;

class VehiculoPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Vehiculo $vehiculo): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return Permisos::gestionarVehiculos($user->rolesDeTaller());
    }

    public function update(User $user, Vehiculo $vehiculo): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Vehiculo $vehiculo): bool
    {
        return $this->create($user);
    }
}
