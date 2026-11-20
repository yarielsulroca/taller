<?php

namespace App\Actions\Maestros;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\Cuit;
use App\Domain\Fiscal\FormaJuridica;
use App\Domain\Fiscal\InferirFormaJuridica;
use App\Domain\Fiscal\TipoPersona;
use App\Domain\Proveedores\CondicionPago;
use App\Models\Proveedor;
use Illuminate\Support\Facades\DB;

final class GuardarProveedor
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos, ?Proveedor $proveedor = null): Proveedor
    {
        return DB::transaction(function () use ($datos, $proveedor): Proveedor {
            $cuit = Cuit::de((string) $datos['cuit']);
            $razonSocial = trim((string) $datos['razon_social']);

            $duplicado = Proveedor::query()
                ->where('cuit', $cuit->numero)
                ->when($proveedor !== null, fn ($consulta) => $consulta->whereKeyNot($proveedor->id))
                ->exists();

            if ($duplicado) {
                throw ExcepcionDeDominio::de(
                    CodigoError::CuitDuplicado,
                    'Ya existe un proveedor con ese CUIT.',
                );
            }

            $forma = isset($datos['forma_juridica']) && $datos['forma_juridica'] !== ''
                ? FormaJuridica::from((string) $datos['forma_juridica'])
                : InferirFormaJuridica::de($razonSocial);

            $condIva = isset($datos['cond_iva']) && $datos['cond_iva'] !== ''
                ? CondicionIva::from((string) $datos['cond_iva'])
                : null;

            $proveedor ??= new Proveedor;
            $proveedor->fill([
                'razon_social' => $razonSocial,
                'cuit' => $cuit->numero,
                'tipo_persona' => TipoPersona::from((string) $datos['tipo_persona']),
                'forma_juridica' => $forma,
                'telefono' => self::texto($datos['telefono'] ?? null),
                'email' => self::texto($datos['email'] ?? null),
                'cond_pago' => CondicionPago::from((string) $datos['cond_pago']),
                'cond_iva' => $condIva,
            ]);
            $proveedor->save();

            return $proveedor;
        });
    }

    private static function texto(mixed $valor): ?string
    {
        $texto = is_string($valor) ? trim($valor) : '';

        return $texto === '' ? null : $texto;
    }
}
