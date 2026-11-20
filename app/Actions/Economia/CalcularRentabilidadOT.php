<?php

namespace App\Actions\Economia;

use App\Domain\Dinero;
use App\Domain\Economia\EstadoMovimiento;
use App\Domain\Economia\RentabilidadOT;
use App\Domain\Economia\SignoMovimiento;
use App\Domain\Ordenes\OrigenPieza;
use App\Models\ItemOT;
use App\Models\Movimiento;
use App\Models\OrdenTrabajo;

final class CalcularRentabilidadOT
{
    public function handle(OrdenTrabajo $orden): RentabilidadOT
    {
        $orden->loadMissing('items');

        $ingresos = (int) Movimiento::query()
            ->where('orden_id', $orden->id)
            ->where('signo', SignoMovimiento::Ingreso->value)
            ->where('estado', EstadoMovimiento::Comprobado->value)
            ->sum('monto_centavos');

        $egresos = (int) Movimiento::query()
            ->where('orden_id', $orden->id)
            ->where('signo', SignoMovimiento::Egreso->value)
            ->where('estado', EstadoMovimiento::Comprobado->value)
            ->sum('monto_centavos');

        $costo = 0;

        foreach ($orden->items as $item) {
            $costo += self::costoItem($item);
        }

        return new RentabilidadOT(
            Dinero::deCentavos($ingresos),
            Dinero::deCentavos($egresos),
            Dinero::deCentavos($costo),
        );
    }

    /**
     * @return array<string, string>
     */
    public function vista(OrdenTrabajo $orden): array
    {
        $rentabilidad = $this->handle($orden);

        return [
            'ingresos' => $rentabilidad->ingresos->formato(),
            'egresos' => $rentabilidad->egresos->formato(),
            'costo_operaciones' => $rentabilidad->costoOperaciones->formato(),
            'resultado' => $rentabilidad->resultado()->formato(),
        ];
    }

    private static function costoItem(ItemOT $item): int
    {
        if ($item->costo_unitario_centavos === null || $item->costo_unitario_centavos <= 0) {
            return 0;
        }

        if ($item->origen_pieza === OrigenPieza::Cliente) {
            return 0;
        }

        $normalizada = trim(str_replace(',', '.', (string) $item->cantidad));

        if (preg_match('/^(?<entero>\d+)(?:\.(?<fraccion>\d{1,2}))?$/', $normalizada, $partes) !== 1) {
            return 0;
        }

        $fraccion = str_pad($partes['fraccion'] ?? '0', 2, '0');
        $centesimas = ((int) $partes['entero']) * 100 + (int) $fraccion;

        return intdiv($centesimas * $item->costo_unitario_centavos, 100);
    }
}
