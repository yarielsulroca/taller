<?php

namespace App\Actions\Maestros;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\Cuit;
use App\Models\Taller;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class GuardarTaller
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(array $datos, ?Taller $taller = null): Taller
    {
        return DB::transaction(function () use ($datos, $taller): Taller {
            $cuit = Cuit::de((string) $datos['cuit']);

            $duplicado = Taller::query()
                ->where('cuit', $cuit->numero)
                ->when($taller !== null, fn ($consulta) => $consulta->whereKeyNot($taller->id))
                ->exists();

            if ($duplicado) {
                throw ExcepcionDeDominio::de(
                    CodigoError::CuitDuplicado,
                    'Ya existe un taller con ese CUIT.',
                );
            }

            $taller ??= new Taller;
            $taller->fill([
                'razon_social' => trim((string) $datos['razon_social']),
                'cuit' => $cuit->numero,
                'cond_iva' => CondicionIva::from((string) $datos['cond_iva']),
                'cond_iva_desde' => $datos['cond_iva_desde'] ?? null,
                'domicilio' => self::texto($datos['domicilio'] ?? null),
                'inicio_actividades' => $datos['inicio_actividades'] ?? null,
                'telefono' => self::texto($datos['telefono'] ?? null),
                'email' => self::texto($datos['email'] ?? null),
            ]);
            $taller->save();

            $logo = $datos['logo'] ?? null;

            if ($logo instanceof UploadedFile) {
                self::guardarLogo($taller, $logo);
            }

            return $taller->fresh() ?? $taller;
        });
    }

    private static function guardarLogo(Taller $taller, UploadedFile $logo): void
    {
        $mime = (string) $logo->getMimeType();
        $esImagen = in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true);

        if (! $esImagen || $logo->getSize() > 2 * 1024 * 1024) {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'El logo tiene que ser JPG, PNG o WebP de hasta 2 MB.',
            );
        }

        $anterior = $taller->logo_path;
        $nombre = Str::uuid()->toString().'.'.$logo->getClientOriginalExtension();
        $ruta = $logo->storeAs('talleres/'.$taller->id, $nombre, 'public');

        if (! is_string($ruta)) {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'No se pudo guardar el logo.',
            );
        }

        $taller->forceFill(['logo_path' => $ruta])->save();

        if (is_string($anterior) && $anterior !== '' && $anterior !== $ruta) {
            Storage::disk('public')->delete($anterior);
        }
    }

    private static function texto(mixed $valor): ?string
    {
        $texto = is_string($valor) ? trim($valor) : '';

        return $texto === '' ? null : $texto;
    }
}
