<?php

namespace App\Actions\Ordenes;

use App\Actions\Notificaciones\Notificar;
use App\Actions\Texto\RegistrarTerminos;
use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Ordenes\EstadoOT;
use App\Domain\Ordenes\NumeroOT;
use App\Models\OrdenTrabajo;
use App\Models\Taller;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Support\Facades\DB;

final class AbrirOT
{
    public function __construct(
        private Notificar $notificar,
        private RegistrarTerminos $registrarTerminos,
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos, User $usuario): OrdenTrabajo
    {
        return DB::transaction(function () use ($datos, $usuario): OrdenTrabajo {
            $taller = Taller::query()->activos()->lockForUpdate()->findOrFail((int) $datos['taller_id']);
            $vehiculo = Vehiculo::query()->activos()->with('cliente')->findOrFail((int) $datos['vehiculo_id']);
            $km = (int) $datos['km_ingreso'];

            if ($km < $vehiculo->km_actual) {
                throw ExcepcionDeDominio::de(
                    CodigoError::KmInvalido,
                    'El km de ingreso no puede ser menor al km actual del vehículo.',
                );
            }

            $enCurso = OrdenTrabajo::query()
                ->where('vehiculo_id', $vehiculo->id)
                ->whereNotIn('estado', [EstadoOT::Cerrada->value, EstadoOT::Cancelada->value])
                ->first();

            $forzar = (bool) ($datos['forzar'] ?? false);

            if ($enCurso instanceof OrdenTrabajo) {
                if (! $forzar) {
                    throw ExcepcionDeDominio::de(
                        CodigoError::OtEnCurso,
                        'El vehículo ya tiene la orden '.$enCurso->numero.' en curso.',
                    );
                }

                if (! $usuario->puedeVerImportes()) {
                    throw ExcepcionDeDominio::de(
                        CodigoError::SinPermiso,
                        'Sólo jefatura o administración puede forzar otra orden en el mismo vehículo.',
                    );
                }
            }

            $ultimo = OrdenTrabajo::query()
                ->where('taller_id', $taller->id)
                ->where('numero', 'like', 'OT-'.now()->format('ym').'-%')
                ->orderByDesc('numero')
                ->lockForUpdate()
                ->value('numero');

            $cliente = $vehiculo->cliente;
            $mecanicoId = isset($datos['mecanico_responsable_id']) && $datos['mecanico_responsable_id'] !== ''
                ? (int) $datos['mecanico_responsable_id']
                : null;

            $orden = new OrdenTrabajo;
            $orden->fill([
                'taller_id' => $taller->id,
                'numero' => NumeroOT::siguiente(is_string($ultimo) ? $ultimo : null, now())->valor,
                'vehiculo_id' => $vehiculo->id,
                'cliente_id' => $cliente->id,
                'empresa_id' => $cliente->empresa_id,
                'mecanico_responsable_id' => $mecanicoId,
                'estado' => EstadoOT::Iniciado,
                'motivo' => trim((string) $datos['motivo']),
                'km_ingreso' => $km,
            ]);
            $orden->save();
            $this->registrarTerminos->handle($orden->motivo);

            if ($mecanicoId === null) {
                $this->notificar->aDestinatarios(
                    TipoNotificacion::OtSinAsignar,
                    'La orden '.$orden->numero.' no tiene mecánico asignado.',
                    'orden',
                    $orden->id,
                );
            }

            if ($km > $vehiculo->km_actual) {
                $vehiculo->forceFill(['km_actual' => $km])->save();
            }

            return $orden;
        });
    }
}
