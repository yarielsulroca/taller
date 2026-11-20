<?php

namespace App\Actions\Ordenes;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Models\EvidenciaOT;
use App\Models\OrdenTrabajo;

final class ArchivarEvidenciaOT
{
    public function handle(OrdenTrabajo $orden, EvidenciaOT $evidencia): void
    {
        if ($evidencia->orden_id !== $orden->id) {
            throw ExcepcionDeDominio::de(
                CodigoError::EstadoInvalido,
                'La evidencia no pertenece a esta orden.',
            );
        }

        if ($orden->estado->esFinal()) {
            throw ExcepcionDeDominio::de(
                CodigoError::EstadoInvalido,
                'No se puede quitar evidencia de una OT cerrada o cancelada.',
            );
        }

        $evidencia->archivar();
    }
}
