<?php

namespace App\Actions\Fiscal;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Fiscal\AmbienteArca;
use App\Domain\Fiscal\Cuit;
use App\Models\Taller;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final class GuardarConexionArca
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function handle(Taller $taller, array $datos): Taller
    {
        $activar = (bool) ($datos['activa'] ?? false);
        $ambiente = AmbienteArca::from((string) ($datos['ambiente'] ?? AmbienteArca::Homologacion->value));
        $crt = $datos['certificado'] ?? null;
        $key = $datos['clave'] ?? null;

        if ($crt instanceof UploadedFile || $key instanceof UploadedFile) {
            if (! $crt instanceof UploadedFile || ! $key instanceof UploadedFile) {
                throw ExcepcionDeDominio::de(
                    CodigoError::ArchivoInvalido,
                    'Hay que subir el certificado y la clave juntos.',
                );
            }

            $par = $this->validarPar($crt, $key);
            $directorio = 'arca/'.$taller->id;
            Storage::disk('local')->put($directorio.'/cert.crt', $par['crt']);
            Storage::disk('local')->put($directorio.'/key.key', $par['key']);

            $taller->forceFill([
                'arca_crt_path' => $directorio.'/cert.crt',
                'arca_key_path' => $directorio.'/key.key',
                'arca_vence_el' => $par['vence'],
                'arca_cuit' => $par['cuit'] ?? $taller->cuit,
            ]);
        }

        if ($activar) {
            $this->asegurarActivable($taller);
        }

        $taller->forceFill([
            'arca_activa' => $activar,
            'arca_ambiente' => $ambiente,
        ])->save();

        return $taller->refresh();
    }

    /**
     * @return array{crt: string, key: string, vence: string, cuit: string|null}
     */
    public function validarPar(UploadedFile $crt, UploadedFile $key): array
    {
        $crtPem = (string) file_get_contents($crt->getRealPath() ?: '');
        $keyPem = (string) file_get_contents($key->getRealPath() ?: '');

        if ($crtPem === '' || $keyPem === '') {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'No se pudo leer el certificado o la clave.',
            );
        }

        $certificado = @openssl_x509_read($crtPem);
        $privada = @openssl_pkey_get_private($keyPem);

        if ($certificado === false || $privada === false || ! openssl_x509_check_private_key($certificado, $privada)) {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'El certificado y la clave no forman un par válido.',
            );
        }

        $datos = openssl_x509_parse($certificado);

        if (! is_array($datos) || ! isset($datos['validTo_time_t'])) {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'No se pudo leer el vencimiento del certificado.',
            );
        }

        $vence = date('Y-m-d', (int) $datos['validTo_time_t']);

        if ($vence < now()->toDateString()) {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'El certificado está vencido.',
            );
        }

        return [
            'crt' => $crtPem,
            'key' => $keyPem,
            'vence' => $vence,
            'cuit' => $this->cuitDelCertificado($datos),
        ];
    }

    public function asegurarActivable(Taller $taller): void
    {
        if ($taller->arca_crt_path === null || $taller->arca_key_path === null) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'No se activa ARCA sin certificado.',
            );
        }

        if ($taller->arca_vence_el !== null && $taller->arca_vence_el->lt(now()->startOfDay())) {
            throw ExcepcionDeDominio::de(
                CodigoError::SolicitudInvalida,
                'El certificado está vencido. Las sugerencias quedan apagadas.',
            );
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function cuitDelCertificado(array $datos): ?string
    {
        $sujeto = $datos['subject'] ?? [];

        if (! is_array($sujeto)) {
            return null;
        }

        $serial = (string) ($sujeto['serialNumber'] ?? $sujeto['CN'] ?? '');
        $digitos = preg_replace('/\D+/', '', $serial) ?? '';

        if (Cuit::esValido($digitos)) {
            return $digitos;
        }

        return null;
    }
}
