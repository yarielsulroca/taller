<?php

namespace App\Domain\Auditoria;

enum AccionAuditoria: string
{
    case Registrar = 'registrar';
    case Editar = 'editar';
    case Anular = 'anular';
    case Comprobar = 'comprobar';
    case Archivar = 'archivar';
    case Configurar = 'configurar';
    case Asignar = 'asignar';
    case Validar = 'validar';
    case Aprobar = 'aprobar';
    case Cancelar = 'cancelar';
    case Reabrir = 'reabrir';
    case CerrarPeriodo = 'cerrar_periodo';
    case ReabrirPeriodo = 'reabrir_periodo';
    case HttpEscritura = 'http_escritura';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Registrar => 'Registrar',
            self::Editar => 'Editar',
            self::Anular => 'Anular',
            self::Comprobar => 'Comprobar',
            self::Archivar => 'Archivar',
            self::Configurar => 'Configurar',
            self::Asignar => 'Asignar',
            self::Validar => 'Validar',
            self::Aprobar => 'Aprobar',
            self::Cancelar => 'Cancelar',
            self::Reabrir => 'Reabrir',
            self::CerrarPeriodo => 'Cerrar período',
            self::ReabrirPeriodo => 'Reabrir período',
            self::HttpEscritura => 'Escritura HTTP',
        };
    }
}
