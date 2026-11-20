<?php

namespace App\Domain\Ocr;

use App\Domain\Dinero;
use App\Domain\Economia\MedioPago;

final readonly class LecturaComprobantePago
{
    public function __construct(
        public ?MedioPago $medio = null,
        public ?Dinero $monto = null,
        public ?string $fecha = null,
        public ?string $contraparte = null,
        public ?string $operacion = null,
        public ?string $cuit = null,
        public ?string $cbuCvu = null,
        public ?string $motivo = null,
        public ?string $origen = null,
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
        $observaciones = array_values(array_filter([
            $this->operacion !== null ? 'Op. '.$this->operacion : null,
            $this->motivo !== null ? 'Motivo: '.$this->motivo : null,
            $this->contraparte !== null ? $this->contraparte : null,
        ]));

        return [
            'medio' => $this->medio?->value,
            'monto' => $this->monto?->formato(),
            'fecha' => $this->fecha,
            'contraparte' => $this->contraparte,
            'operacion' => $this->operacion,
            'cuit' => $this->cuit,
            'cbu_cvu' => $this->cbuCvu,
            'motivo' => $this->motivo,
            'origen' => $this->origen,
            'observaciones' => $observaciones !== [] ? implode(' · ', $observaciones) : null,
            'vacio' => $this->vacio,
        ];
    }
}
