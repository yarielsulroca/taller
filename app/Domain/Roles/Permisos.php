<?php

namespace App\Domain\Roles;

final class Permisos
{
    /**
     * @param  list<Rol>  $roles
     */
    public static function puede(array $roles, Rol ...$buscados): bool
    {
        if ($buscados === []) {
            return false;
        }

        foreach ($roles as $rol) {
            if (in_array($rol, $buscados, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function puedeVerImportes(array $roles): bool
    {
        return self::puede($roles, Rol::Admin, Rol::Administracion, Rol::JefeTaller);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function esSoloMecanico(array $roles): bool
    {
        if ($roles === []) {
            return false;
        }

        foreach ($roles as $rol) {
            if ($rol !== Rol::Mecanico) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function accederContabilidad(array $roles): bool
    {
        return ! self::esSoloMecanico($roles);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function accederAdministracion(array $roles): bool
    {
        return self::puede($roles, Rol::Admin, Rol::Administracion);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function gestionarClientes(array $roles): bool
    {
        return self::puede($roles, Rol::Admin, Rol::Administracion, Rol::Recepcion);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function gestionarVehiculos(array $roles): bool
    {
        return self::gestionarClientes($roles);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function gestionarProveedores(array $roles): bool
    {
        return self::accederAdministracion($roles);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function gestionarTrabajadores(array $roles): bool
    {
        return self::puede($roles, Rol::Admin);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function gestionarFiscal(array $roles): bool
    {
        return self::accederAdministracion($roles);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function gestionarArca(array $roles): bool
    {
        return self::puede($roles, Rol::Admin);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function gestionarCatalogos(array $roles): bool
    {
        return self::accederAdministracion($roles);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function abrirOT(array $roles): bool
    {
        return self::puede($roles, Rol::Admin, Rol::Administracion, Rol::JefeTaller, Rol::Recepcion);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function operarOT(array $roles): bool
    {
        return self::puede(
            $roles,
            Rol::Admin,
            Rol::Administracion,
            Rol::JefeTaller,
            Rol::Mecanico,
            Rol::Recepcion,
        );
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function validarCierreTecnico(array $roles): bool
    {
        return self::puede($roles, Rol::Admin, Rol::Administracion, Rol::JefeTaller);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function cancelarOT(array $roles): bool
    {
        return self::puede($roles, Rol::Admin, Rol::Administracion, Rol::JefeTaller);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function reabrirOT(array $roles): bool
    {
        return self::puede($roles, Rol::Admin);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function gestionarEconomico(array $roles): bool
    {
        return self::puede($roles, Rol::Admin, Rol::Administracion);
    }

    /**
     * @param  list<Rol>  $roles
     */
    public static function anularMovimiento(array $roles): bool
    {
        return self::puede($roles, Rol::Admin);
    }

    /**
     * Gastos fijos y resolución de vencimientos: quien maneja el dinero.
     *
     * @param  list<Rol>  $roles
     */
    public static function gestionarVencimientos(array $roles): bool
    {
        return self::gestionarEconomico($roles);
    }

    /**
     * Cierre / reapertura de período: sólo admin (RF-104, UC-003).
     *
     * @param  list<Rol>  $roles
     */
    public static function cerrarPeriodo(array $roles): bool
    {
        return self::puede($roles, Rol::Admin);
    }

    /**
     * Consulta del libro de auditoría: sólo admin.
     *
     * @param  list<Rol>  $roles
     */
    public static function verAuditoria(array $roles): bool
    {
        return self::puede($roles, Rol::Admin);
    }
}
