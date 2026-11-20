<?php

namespace App\Actions\Maestros;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Vehiculos\VistaFoto;
use App\Models\FotoVehiculo;
use App\Models\Vehiculo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class GuardarFotosVehiculo
{
    /**
     * @param  array<int, UploadedFile>  $archivos
     */
    public function handle(Vehiculo $vehiculo, array $archivos, VistaFoto $vista, ?string $nota = null): void
    {
        if ($archivos === []) {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'Hay que adjuntar al menos una foto.',
            );
        }

        if (count($archivos) > 10) {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'Como máximo se suben 10 fotos por vez.',
            );
        }

        foreach ($archivos as $archivo) {
            if (! self::esValida($archivo)) {
                throw ExcepcionDeDominio::de(
                    CodigoError::ArchivoInvalido,
                    'Hay una foto que no es JPG, PNG o WebP de hasta 10 MB. No se guardó ninguna.',
                );
            }
        }

        DB::transaction(function () use ($vehiculo, $archivos, $vista, $nota): void {
            foreach ($archivos as $indice => $archivo) {
                $vistaDeEsta = $indice === 0 ? $vista : VistaFoto::Otra;

                if ($vistaDeEsta === VistaFoto::Delantera) {
                    FotoVehiculo::query()
                        ->where('vehiculo_id', $vehiculo->id)
                        ->where('vista', VistaFoto::Delantera)
                        ->whereNull('archived_at')
                        ->update(['vista' => VistaFoto::Otra]);
                }

                $nombre = Str::uuid()->toString().'.'.$archivo->getClientOriginalExtension();
                $ruta = $archivo->storeAs('vehiculos/'.$vehiculo->id, $nombre, 'public');

                if (! is_string($ruta)) {
                    throw ExcepcionDeDominio::de(
                        CodigoError::ArchivoInvalido,
                        'No se pudo guardar la foto.',
                    );
                }

                FotoVehiculo::query()->create([
                    'vehiculo_id' => $vehiculo->id,
                    'vista' => $vistaDeEsta,
                    'archivo_path' => $ruta,
                    'nombre_original' => $archivo->getClientOriginalName(),
                    'content_type' => $archivo->getMimeType() ?? 'application/octet-stream',
                    'nota' => $nota,
                ]);
            }
        });
    }

    public function marcarPortada(FotoVehiculo $foto): void
    {
        DB::transaction(function () use ($foto): void {
            FotoVehiculo::query()
                ->where('vehiculo_id', $foto->vehiculo_id)
                ->where('vista', VistaFoto::Delantera)
                ->whereNull('archived_at')
                ->whereKeyNot($foto->id)
                ->update(['vista' => VistaFoto::Otra]);

            $foto->vista = VistaFoto::Delantera;
            $foto->save();
        });
    }

    private static function esValida(UploadedFile $archivo): bool
    {
        if (! $archivo->isValid()) {
            return false;
        }

        if ($archivo->getSize() > 10 * 1024 * 1024) {
            return false;
        }

        $mime = $archivo->getMimeType();

        return in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true);
    }
}
