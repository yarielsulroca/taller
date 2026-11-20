<?php

namespace App\Actions\Maestros;

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\Cuit;
use App\Domain\Fiscal\FormaJuridica;
use App\Domain\Fiscal\InferirFormaJuridica;
use App\Domain\Fiscal\TipoDocumento;
use App\Domain\Fiscal\TipoPersona;
use App\Models\Cliente;
use App\Models\Empresa;
use Illuminate\Support\Facades\DB;

final class GuardarCliente
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos, ?Cliente $cliente = null): Cliente
    {
        return DB::transaction(function () use ($datos, $cliente): Cliente {
            $tipoDoc = TipoDocumento::from((string) $datos['tipo_doc']);
            $nombre = trim((string) $datos['nombre']);
            $nroDoc = self::documento($tipoDoc, (string) $datos['nro_doc']);
            $empresaId = isset($datos['empresa_id']) && $datos['empresa_id'] !== ''
                ? (int) $datos['empresa_id']
                : null;

            if ($empresaId !== null) {
                Empresa::query()->activos()->findOrFail($empresaId);
            }

            $forma = isset($datos['forma_juridica']) && $datos['forma_juridica'] !== ''
                ? FormaJuridica::from((string) $datos['forma_juridica'])
                : InferirFormaJuridica::de($nombre);

            $cliente ??= new Cliente;
            $cliente->fill([
                'nombre' => $nombre,
                'tipo_doc' => $tipoDoc,
                'nro_doc' => $nroDoc,
                'telefono' => self::texto($datos['telefono'] ?? null),
                'email' => self::texto($datos['email'] ?? null),
                'cond_iva' => CondicionIva::from((string) $datos['cond_iva']),
                'tipo_persona' => TipoPersona::from((string) $datos['tipo_persona']),
                'forma_juridica' => $forma,
                'empresa_id' => $empresaId,
            ]);
            $cliente->save();

            foreach ($cliente->vehiculos as $vehiculo) {
                $vehiculo->save();
            }

            return $cliente;
        });
    }

    private static function documento(TipoDocumento $tipo, string $nro): string
    {
        $nro = trim($nro);

        if (in_array($tipo, [TipoDocumento::Cuit, TipoDocumento::Cuil], true)) {
            return Cuit::de($nro)->numero;
        }

        return $nro;
    }

    private static function texto(mixed $valor): ?string
    {
        $texto = is_string($valor) ? trim($valor) : '';

        return $texto === '' ? null : $texto;
    }
}
