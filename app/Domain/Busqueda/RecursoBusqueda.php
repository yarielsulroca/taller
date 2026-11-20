<?php

namespace App\Domain\Busqueda;

enum RecursoBusqueda: string
{
    case Talleres = 'talleres';
    case Clientes = 'clientes';
    case Empresas = 'empresas';
    case Vehiculos = 'vehiculos';
    case Proveedores = 'proveedores';
    case Trabajadores = 'trabajadores';
    case Ordenes = 'ordenes';
}
