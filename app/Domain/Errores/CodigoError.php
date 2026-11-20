<?php

namespace App\Domain\Errores;

enum CodigoError: string
{
    case SolicitudInvalida = 'solicitud_invalida';
    case NoAutenticado = 'no_autenticado';
    case SinPermiso = 'sin_permiso';
    case NoEncontrado = 'no_encontrado';
    case EstadoInvalido = 'estado_invalido';
    case OtCerrada = 'ot_cerrada';
    case PatenteDuplicada = 'patente_duplicada';
    case CuitDuplicado = 'cuit_duplicado';
    case FacturaDuplicada = 'factura_duplicada';
    case CobroExcedeSaldo = 'cobro_excede_saldo';
    case ConflictoConcurrencia = 'conflicto_concurrencia';
    case UltimoAdmin = 'ultimo_admin';
    case PeriodoCerrado = 'periodo_cerrado';
    case TallerDistinto = 'taller_distinto';
    case IvaNoCuadra = 'iva_no_cuadra';
    case TipoComprobanteInvalido = 'tipo_comprobante_invalido';
    case ArchivoInvalido = 'archivo_invalido';
    case KmInvalido = 'km_invalido';
    case OtEnCurso = 'ot_en_curso';
    case PresupuestoVencido = 'presupuesto_vencido';
    case ErrorInterno = 'error_interno';

    public function status(): int
    {
        return match ($this) {
            self::SolicitudInvalida => 400,
            self::NoAutenticado => 401,
            self::SinPermiso => 403,
            self::NoEncontrado => 404,
            self::IvaNoCuadra, self::TipoComprobanteInvalido, self::ArchivoInvalido, self::KmInvalido, self::PresupuestoVencido => 422,
            self::ErrorInterno => 500,
            default => 409,
        };
    }
}
