<?php

namespace App\Domain\Economia;

use App\Domain\Dinero;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

final readonly class LineaCompra
{
    public string $cantidad;

    private int $cantidadCentesimas;

    public function __construct(
        public string $descripcion,
        string $cantidad,
        public Dinero $precioUnitario,
        public AlicuotaIva $alicuota,
    ) {
        $this->cantidadCentesimas = self::cantidadEnCentesimas($cantidad);
        $this->cantidad = $cantidad;
    }

    public function neto(): Dinero
    {
        return Dinero::deCentavos(intdiv($this->cantidadCentesimas * $this->precioUnitario->centavos(), 100));
    }

    public function iva(): Dinero
    {
        return $this->alicuota->ivaDe($this->neto());
    }

    public function subtotal(): Dinero
    {
        return $this->neto()->sumar($this->iva());
    }

    private static function cantidadEnCentesimas(string $cantidad): int
    {
        $normalizada = trim(str_replace(',', '.', $cantidad));

        if (preg_match('/^(?<entero>\d+)(?:\.(?<fraccion>\d{1,2}))?$/', $normalizada, $partes) !== 1) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'La cantidad tiene que ser mayor a cero.',
            );
        }

        $fraccion = str_pad($partes['fraccion'] ?? '0', 2, '0');
        $centesimas = ((int) $partes['entero']) * 100 + (int) $fraccion;

        if ($centesimas <= 0) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'La cantidad tiene que ser mayor a cero.',
            );
        }

        return $centesimas;
    }
}
