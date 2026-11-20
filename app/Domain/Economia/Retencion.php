<?php

namespace App\Domain\Economia;

use App\Domain\Dinero;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

/**
 * Certificado de retención que acompaña a un cobro o a un pago a proveedor (RN-129).
 */
final readonly class Retencion
{
    public function __construct(
        public TipoRetencion $tipo,
        public string $numero,
        public Dinero $monto,
    ) {
        if ($this->monto->esCero() || $this->monto->esNegativo()) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'La retención tiene que ser mayor a cero.',
            );
        }

        if (trim($this->numero) === '') {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'La retención necesita el número de certificado.',
            );
        }
    }

    /**
     * @param  mixed  $filas  Lista cruda de {tipo, numero, monto}
     * @return list<self>
     */
    public static function desdeLista(mixed $filas): array
    {
        if (! is_array($filas)) {
            return [];
        }

        $retenciones = [];

        foreach ($filas as $fila) {
            if (! is_array($fila)) {
                continue;
            }

            $tipo = $fila['tipo'] ?? null;
            $monto = $fila['monto'] ?? null;

            if (! is_string($tipo) || $tipo === '' || $monto === null || $monto === '') {
                continue;
            }

            $retenciones[] = new self(
                TipoRetencion::from($tipo),
                trim((string) ($fila['numero'] ?? '')),
                Dinero::de((string) $monto),
            );
        }

        return $retenciones;
    }

    /**
     * @param  list<self>  $retenciones
     */
    public static function total(array $retenciones): Dinero
    {
        $total = Dinero::cero();

        foreach ($retenciones as $retencion) {
            $total = $total->sumar($retencion->monto);
        }

        return $total;
    }
}
