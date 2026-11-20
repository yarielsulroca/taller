<?php

namespace App\Domain\Fiscal;

final readonly class SugerenciaPadron
{
    public function __construct(
        public string $razonSocial,
        public ?CondicionIva $condIva,
        public ?string $domicilio,
    ) {}

    /**
     * @return array{razon_social: string, cond_iva: string|null, cond_iva_etiqueta: string|null, domicilio: string|null}
     */
    public function vista(): array
    {
        return [
            'razon_social' => $this->razonSocial,
            'cond_iva' => $this->condIva?->value,
            'cond_iva_etiqueta' => $this->condIva?->etiqueta(),
            'domicilio' => $this->domicilio,
        ];
    }
}
