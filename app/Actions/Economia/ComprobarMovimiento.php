<?php

namespace App\Actions\Economia;

use App\Actions\Auditoria\RegistrarAuditoria;
use App\Domain\Auditoria\AccionAuditoria;
use App\Domain\Economia\EstadoMovimiento;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Periodos\AsegurarPeriodoAbierto;
use App\Models\Movimiento;

final class ComprobarMovimiento
{
    public function __construct(private RegistrarAuditoria $auditoria) {}

    public function handle(Movimiento $movimiento): Movimiento
    {
        if ($movimiento->estado !== EstadoMovimiento::Pendiente) {
            throw ExcepcionDeDominio::de(
                CodigoError::EstadoInvalido,
                'Sólo se comprueba un movimiento pendiente.',
            );
        }

        AsegurarPeriodoAbierto::para($movimiento->taller_id, $movimiento->fecha);

        if (! $movimiento->medio->esEfectivo()) {
            $movimiento->loadMissing('adjuntos');

            if ($movimiento->adjuntos->isEmpty()) {
                throw ExcepcionDeDominio::de(
                    CodigoError::ArchivoInvalido,
                    'Hay que adjuntar el comprobante si el medio no es efectivo.',
                );
            }
        }

        $antes = ['estado' => $movimiento->estado->value];
        $movimiento->estado = EstadoMovimiento::Comprobado;
        $movimiento->save();

        $this->auditoria->handle(
            AccionAuditoria::Comprobar,
            'movimiento',
            $movimiento->id,
            $antes,
            ['estado' => EstadoMovimiento::Comprobado->value],
        );

        return $movimiento;
    }
}
