<?php

namespace App\Actions\Ordenes;

use App\Actions\Economia\GenerarCuentaPorCobrarOT;
use App\Domain\Dinero;
use App\Domain\Ordenes\EstadoOT;
use App\Domain\Ordenes\LineaPresupuesto;
use App\Domain\Ordenes\TotalesOT;
use App\Models\ItemOT;
use App\Models\OrdenTrabajo;

final class RecalcularTotalesOT
{
    public function __construct(private GenerarCuentaPorCobrarOT $generarCuenta) {}

    public function handle(OrdenTrabajo $orden): void
    {
        $orden->loadMissing('items');

        $lineas = $orden->items
            ->map(fn (ItemOT $item): LineaPresupuesto => new LineaPresupuesto(
                tipo: $item->tipo,
                cantidad: (string) $item->cantidad,
                precioUnitario: $item->precio_unitario_centavos === null
                    ? null
                    : Dinero::deCentavos($item->precio_unitario_centavos),
                descuento: Dinero::deCentavos($item->descuento_centavos),
                origen: $item->origen_pieza,
            ))
            ->all();

        $totalAnterior = $orden->total_centavos;
        $totalNuevo = TotalesOT::de($lineas)->centavos();

        $orden->forceFill([
            'total_centavos' => $totalNuevo,
        ])->save();

        // Si la OT ya tiene cuenta por cobrar y cambió el total, se recalcula (RN-133).
        if ($totalAnterior !== $totalNuevo && in_array($orden->estado, [EstadoOT::PendientePago, EstadoOT::Cobrado], true)) {
            $this->generarCuenta->handle($orden, avisar: false);
        }
    }
}
