<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\Comprobante;
use App\Models\User;

class ComprobantePolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->esSoloMecanico();
    }

    public function view(User $user, Comprobante $comprobante): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return Permisos::gestionarEconomico($user->rolesDeTaller());
    }
}
