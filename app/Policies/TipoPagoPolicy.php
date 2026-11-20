<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\TipoPago;
use App\Models\User;

class TipoPagoPolicy
{
    public function viewAny(User $user): bool
    {
        return Permisos::gestionarCatalogos($user->rolesDeTaller());
    }

    public function view(User $user, TipoPago $tipoPago): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, TipoPago $tipoPago): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, TipoPago $tipoPago): bool
    {
        return $this->viewAny($user);
    }
}
