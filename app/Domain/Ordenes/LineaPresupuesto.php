<?php

namespace App\Domain\Ordenes;

use App\Domain\Dinero;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;

final readonly class LineaPresupuesto
{
    public string $cantidad;

    private int $cantidadCentesimas;

    public function __construct(
        public TipoItem $tipo,
        string $cantidad,
        public ?Dinero $precioUnitario,
        public Dinero $descuento,
        public ?OrigenPieza $origen = null,
    ) {
        $this->cantidadCentesimas = self::cantidadEnCentesimas($cantidad);
        $this->cantidad = $cantidad;
    }

    public function computaEnTotal(): bool
    {
        if ($this->precioUnitario === null || $this->precioUnitario->esCero()) {
            return false;
        }

        return ! ($this->tipo === TipoItem::Repuesto && $this->origen === OrigenPieza::Cliente);
    }

    public function subtotal(): Dinero
    {
        if (! $this->computaEnTotal() || $this->precioUnitario === null) {
            return Dinero::cero();
        }

        $bruto = intdiv($this->cantidadCentesimas * $this->precioUnitario->centavos(), 100);
        $neto = $bruto - $this->descuento->centavos();

        return Dinero::deCentavos(max(0, $neto));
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
