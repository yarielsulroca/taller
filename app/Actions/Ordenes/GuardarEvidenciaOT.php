<?php

namespace App\Actions\Ordenes;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Ordenes\MomentoEvidencia;
use App\Models\EvidenciaOT;
use App\Models\OrdenTrabajo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class GuardarEvidenciaOT
{
    /**
     * @param  array<int, UploadedFile>  $archivos
     */
    public function handle(OrdenTrabajo $orden, array $archivos, MomentoEvidencia $momento, ?int $itemId, ?string $nota): void
    {
        if ($archivos === []) {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'Hay que adjuntar al menos un archivo.',
            );
        }

        foreach ($archivos as $archivo) {
            if (! self::esValido($archivo)) {
                throw ExcepcionDeDominio::de(
                    CodigoError::ArchivoInvalido,
                    'La evidencia tiene que ser imagen o video de hasta 20 MB.',
                );
            }
        }

        DB::transaction(function () use ($orden, $archivos, $momento, $itemId, $nota): void {
            foreach ($archivos as $archivo) {
                $nombre = Str::uuid()->toString().'.'.$archivo->getClientOriginalExtension();
                $ruta = $archivo->storeAs('ordenes/'.$orden->id, $nombre, 'public');

                if (! is_string($ruta)) {
                    throw ExcepcionDeDominio::de(
                        CodigoError::ArchivoInvalido,
                        'No se pudo guardar la evidencia.',
                    );
                }

                EvidenciaOT::query()->create([
                    'orden_id' => $orden->id,
                    'item_id' => $itemId,
                    'momento' => $momento,
                    'archivo_path' => $ruta,
                    'nombre_original' => $archivo->getClientOriginalName(),
                    'content_type' => $archivo->getMimeType() ?? 'application/octet-stream',
                    'nota' => $nota,
                ]);
            }
        });
    }

    private static function esValido(UploadedFile $archivo): bool
    {
        $mime = (string) $archivo->getMimeType();
        $esMedio = str_starts_with($mime, 'image/') || str_starts_with($mime, 'video/');

        return $esMedio && $archivo->getSize() <= 20 * 1024 * 1024;
    }
}
