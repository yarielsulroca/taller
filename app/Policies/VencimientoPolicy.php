<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\User;
use App\Models\Vencimiento;

class VencimientoPolicy
{
    public function viewAny(User $user): bool
    {
        return Permisos::accederContabilidad($user->rolesDeTaller());
    }

    public function view(User $user, Vencimiento $vencimiento): bool
    {
        return $this->viewAny($user);
    }

    public function resolver(User $user, Vencimiento $vencimiento): bool
    {
        return Permisos::gestionarVencimientos($user->rolesDeTaller());
    }
}
