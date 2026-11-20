<?php

namespace App\Policies;

use App\Domain\Roles\Permisos;
use App\Models\OrdenTrabajo;
use App\Models\User;

class OrdenTrabajoPolicy
{
    public function viewAny(User $user): bool
    {
        return Permisos::operarOT($user->rolesDeTaller());
    }

    public function view(User $user, OrdenTrabajo $ordenTrabajo): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return Permisos::abrirOT($user->rolesDeTaller());
    }

    public function update(User $user, OrdenTrabajo $ordenTrabajo): bool
    {
        return Permisos::operarOT($user->rolesDeTaller());
    }

    public function transicionar(User $user, OrdenTrabajo $ordenTrabajo): bool
    {
        return $this->update($user, $ordenTrabajo);
    }

    public function validarCierre(User $user, OrdenTrabajo $ordenTrabajo): bool
    {
        return Permisos::validarCierreTecnico($user->rolesDeTaller());
    }

    public function cancelar(User $user, OrdenTrabajo $ordenTrabajo): bool
    {
        return Permisos::cancelarOT($user->rolesDeTaller());
    }

    public function reabrir(User $user, OrdenTrabajo $ordenTrabajo): bool
    {
        return Permisos::reabrirOT($user->rolesDeTaller());
    }

    public function verImportes(User $user, OrdenTrabajo $ordenTrabajo): bool
    {
        return Permisos::puedeVerImportes($user->rolesDeTaller());
    }
}
