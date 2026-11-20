<?php

namespace App\Actions\Fiscal;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Models\PuntoVenta;
use App\Models\Taller;

final class GuardarPuntoVenta
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(Taller $taller, array $datos): PuntoVenta
    {
        $numero = (int) $datos['numero'];
        $existe = PuntoVenta::query()
            ->where('taller_id', $taller->id)
            ->where('numero', $numero)
            ->first();

        if ($existe instanceof PuntoVenta) {
            if ($existe->activo) {
                throw ExcepcionDeDominio::de(
                    CodigoError::SolicitudInvalida,
                    'Ese punto de venta ya está cargado.',
                );
            }

            $existe->forceFill([
                'activo' => true,
                'alias' => isset($datos['alias']) ? trim((string) $datos['alias']) : $existe->alias,
            ])->save();

            return $existe;
        }

        $punto = new PuntoVenta;
        $punto->fill([
            'taller_id' => $taller->id,
            'numero' => $numero,
            'alias' => isset($datos['alias']) && $datos['alias'] !== '' ? trim((string) $datos['alias']) : null,
            'activo' => true,
        ]);
        $punto->save();

        return $punto;
    }
}
