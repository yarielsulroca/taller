<?php

namespace App\Domain\Ocr;

use App\Domain\Dinero;
use App\Domain\Economia\TipoComprobante;

final readonly class LecturaComprobante
{
    /**
     * @param  list<array{alicuota: string, neto: string, iva: string}>  $ivas
     */
    public function __construct(
        public ?string $cuitEmisor = null,
        public ?string $emisorRazon = null,
        public ?string $receptorRazon = null,
        public ?TipoComprobante $tipo = null,
        public ?int $ptoVenta = null,
        public ?int $numero = null,
        public ?string $fecha = null,
        public ?Dinero $neto = null,
        public ?Dinero $iva = null,
        public ?Dinero $noGravado = null,
        public ?Dinero $percepciones = null,
        public ?Dinero $total = null,
        public ?string $cae = null,
        public array $ivas = [],
        public bool $vacio = true,
    ) {}

    public static function vacia(): self
    {
        return new self;
    }

    /**
     * @return array<string, mixed>
     */
    public function vista(): array
    {
        return [
            'cuit_emisor' => $this->cuitEmisor,
            'emisor_razon' => $this->emisorRazon,
            'receptor_razon' => $this->receptorRazon,
            'tipo' => $this->tipo?->value,
            'pto_venta' => $this->ptoVenta,
            'numero' => $this->numero,
            'fecha' => $this->fecha,
            'neto' => $this->neto?->formato(),
            'iva' => $this->iva?->formato(),
            'no_gravado' => $this->noGravado?->formato() ?? '0.00',
            'percepciones' => $this->percepciones?->formato() ?? '0.00',
            'total' => $this->total?->formato(),
            'cae' => $this->cae,
            'ivas' => $this->ivas,
            'vacio' => $this->vacio,
        ];
    }
}
