<?php

namespace App\Actions\Ocr;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Ocr\ExtractorTexto;
use App\Domain\Ocr\ParserComprobantePago;
use App\Support\Ocr\ExtractorTextoComprobante;
use Illuminate\Http\UploadedFile;

final class LeerComprobantePagoOcr
{
    public function __construct(
        private ParserComprobantePago $parser,
        private ExtractorTexto $extractor,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(UploadedFile $archivo): array
    {
        $mime = (string) $archivo->getMimeType();
        $ruta = $archivo->getRealPath();

        if ($ruta === false || $ruta === '') {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'No se pudo leer el archivo del comprobante de pago.',
            );
        }

        $texto = $this->extractor->extraer($ruta, $mime);
        $lectura = $this->parser->parsear($texto);
        $vista = $lectura->vista();

        $metodo = $this->extractor instanceof ExtractorTextoComprobante
            ? $this->extractor->ultimoMetodo()
            : 'desconocido';
        $tesseractOk = $this->extractor instanceof ExtractorTextoComprobante
            ? $this->extractor->tesseractDisponible()
            : false;
        $caracteres = mb_strlen(trim($texto));

        if ($lectura->vacio) {
            $mensaje = $caracteres === 0
                ? ($tesseractOk
                    ? 'No se pudo leer el comprobante. Probá con una captura JPG/PNG nítida (desde Mercado Pago o el banco), o completá a mano.'
                    : 'No hay OCR disponible. Completá a mano o instalá Tesseract.')
                : 'Se leyó la imagen, pero no se reconocieron monto/fecha solos. El archivo queda como respaldo: completá monto, fecha y medio a mano y guardá.';
        } else {
            $mensaje = 'Datos cargados abajo. Revisalos, elegí cliente/proveedor y guardá: el archivo se adjunta solo.';
        }

        $vista['diagnostico'] = [
            'caracteres' => $caracteres,
            'metodo' => $metodo,
            'tesseract' => $tesseractOk,
            'mensaje' => $mensaje,
            'texto_muestra' => $caracteres > 0
                ? mb_substr(preg_replace('/\s+/', ' ', $texto) ?? $texto, 0, 280)
                : null,
        ];

        return $vista;
    }
}
