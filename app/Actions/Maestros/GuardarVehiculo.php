<?php

namespace App\Actions\Maestros;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Vehiculos\Patente;
use App\Models\Cliente;
use App\Models\Vehiculo;
use Illuminate\Support\Facades\DB;

final class GuardarVehiculo
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos, ?Vehiculo $vehiculo = null): Vehiculo
    {
        return DB::transaction(function () use ($datos, $vehiculo): Vehiculo {
            $patente = Patente::de((string) $datos['patente']);
            $km = (int) $datos['km_actual'];

            if ($km < 0) {
                throw ExcepcionDeDominio::de(
                    CodigoError::KmInvalido,
                    'El kilometraje no puede ser negativo.',
                );
            }

            $duplicado = Vehiculo::query()
                ->where('patente', $patente->valor)
                ->when($vehiculo !== null, fn ($consulta) => $consulta->whereKeyNot($vehiculo->id))
                ->exists();

            if ($duplicado) {
                throw ExcepcionDeDominio::de(
                    CodigoError::PatenteDuplicada,
                    'Ya existe un vehículo con esa patente.',
                );
            }

            if ($vehiculo !== null && $km < $vehiculo->km_actual) {
                throw ExcepcionDeDominio::de(
                    CodigoError::KmInvalido,
                    'El kilometraje no puede disminuir.',
                );
            }

            $cliente = Cliente::query()->activos()->findOrFail((int) $datos['cliente_id']);

            $vehiculo ??= new Vehiculo;
            $vehiculo->fill([
                'patente' => $patente->valor,
                'marca' => trim((string) $datos['marca']),
                'modelo' => trim((string) $datos['modelo']),
                'anio' => isset($datos['anio']) && $datos['anio'] !== ''
                    ? (int) $datos['anio']
                    : null,
                'vin' => self::texto($datos['vin'] ?? null),
                'motor' => self::texto($datos['motor'] ?? null),
                'color' => self::texto($datos['color'] ?? null),
                'km_actual' => $km,
                'cliente_id' => $cliente->id,
            ]);
            $vehiculo->save();

            return $vehiculo;
        });
    }

    private static function texto(mixed $valor): ?string
    {
        $texto = is_string($valor) ? trim($valor) : '';

        return $texto === '' ? null : $texto;
    }
}
