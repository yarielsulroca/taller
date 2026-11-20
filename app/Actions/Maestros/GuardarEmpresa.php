<?php

namespace App\Actions\Maestros;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\Cuit;
use App\Domain\Fiscal\FormaJuridica;
use App\Domain\Fiscal\InferirFormaJuridica;
use App\Domain\Fiscal\TipoPersona;
use App\Models\Empresa;
use Illuminate\Support\Facades\DB;

final class GuardarEmpresa
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos, ?Empresa $empresa = null): Empresa
    {
        return DB::transaction(function () use ($datos, $empresa): Empresa {
            $cuit = Cuit::de((string) $datos['cuit']);
            $razonSocial = trim((string) $datos['razon_social']);

            $duplicado = Empresa::query()
                ->where('cuit', $cuit->numero)
                ->when($empresa !== null, fn ($consulta) => $consulta->whereKeyNot($empresa->id))
                ->exists();

            if ($duplicado) {
                throw ExcepcionDeDominio::de(
                    CodigoError::CuitDuplicado,
                    'Ya existe una empresa con ese CUIT.',
                );
            }

            $forma = isset($datos['forma_juridica']) && $datos['forma_juridica'] !== ''
                ? FormaJuridica::from((string) $datos['forma_juridica'])
                : InferirFormaJuridica::de($razonSocial);

            $empresa ??= new Empresa;
            $empresa->fill([
                'razon_social' => $razonSocial,
                'cuit' => $cuit->numero,
                'cond_iva' => CondicionIva::from((string) $datos['cond_iva']),
                'tipo_persona' => TipoPersona::from((string) $datos['tipo_persona']),
                'forma_juridica' => $forma,
                'telefono' => self::texto($datos['telefono'] ?? null),
                'email' => self::texto($datos['email'] ?? null),
                'direccion' => self::texto($datos['direccion'] ?? null),
            ]);
            $empresa->save();

            foreach ($empresa->clientes as $cliente) {
                $cliente->save();
            }

            return $empresa;
        });
    }

    private static function texto(mixed $valor): ?string
    {
        $texto = is_string($valor) ? trim($valor) : '';

        return $texto === '' ? null : $texto;
    }
}
