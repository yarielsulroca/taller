<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\Movimiento;
use App\Models\User;

class MovimientoPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->esSoloMecanico();
    }

    public function view(User $user, Movimiento $movimiento): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return Permisos::gestionarEconomico($user->rolesDeTaller());
    }

    public function anular(User $user, Movimiento $movimiento): bool
    {
        return Permisos::anularMovimiento($user->rolesDeTaller());
    }
}
