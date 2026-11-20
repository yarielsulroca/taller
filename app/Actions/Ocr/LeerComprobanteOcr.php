<?php

namespace App\Actions\Ocr;

use App\Domain\Errores\CodigoError;
use App\Domain\Errores\ExcepcionDeDominio;
use App\Domain\Ocr\ExtractorTexto;
use App\Domain\Ocr\ParserAfip;
use App\Domain\Ocr\ParserComprobantePago;
use App\Models\Proveedor;
use App\Models\Taller;
use App\Support\Ocr\ExtractorTextoComprobante;
use Illuminate\Http\UploadedFile;

final class LeerComprobanteOcr
{
    public function __construct(
        private ParserAfip $parser,
        private ParserComprobantePago $parserPago,
        private ExtractorTexto $extractor,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(UploadedFile $archivo, ?int $tallerId = null): array
    {
        $mime = (string) $archivo->getMimeType();
        $ruta = $archivo->getRealPath();

        if ($ruta === false || $ruta === '') {
            throw ExcepcionDeDominio::de(
                CodigoError::ArchivoInvalido,
                'No se pudo leer el archivo del comprobante.',
            );
        }

        $cuitTaller = null;
        $taller = null;

        if ($tallerId !== null) {
            $taller = Taller::query()->find($tallerId);
            $cuitTaller = $taller instanceof Taller ? $taller->cuit : null;
        }

        $texto = $this->extractor->extraer($ruta, $mime);
        $lectura = $this->parser->parsear($texto, $cuitTaller);
        $vista = $lectura->vista();
        $vista['proveedor_id'] = null;
        $vista['proveedor_nombre'] = null;
        $vista['origen_sugerido'] = 'taller';

        if (is_string($lectura->cuitEmisor)) {
            $proveedor = Proveedor::query()
                ->activos()
                ->where('cuit', $lectura->cuitEmisor)
                ->first();

            if ($proveedor instanceof Proveedor) {
                $vista['proveedor_id'] = $proveedor->id;
                $vista['proveedor_nombre'] = $proveedor->razon_social;
            }

            // Si el CUIT leído no es el del taller, es una compra (factura de proveedor).
            if ($cuitTaller !== null && $lectura->cuitEmisor !== $cuitTaller) {
                $vista['origen_sugerido'] = 'proveedor';
            } elseif ($cuitTaller === null && $lectura->cuitEmisor !== null) {
                $vista['origen_sugerido'] = 'proveedor';
            }
        }

        $metodo = $this->extractor instanceof ExtractorTextoComprobante
            ? $this->extractor->ultimoMetodo()
            : 'desconocido';
        $tesseractOk = $this->extractor instanceof ExtractorTextoComprobante
            ? $this->extractor->tesseractDisponible()
            : false;
        $caracteres = mb_strlen(trim($texto));

        $mensaje = null;

        if ($lectura->vacio) {
            if ($caracteres === 0) {
                $mensaje = $tesseractOk
                    ? 'No se pudo leer texto del archivo. Si es un PDF de AFIP, volvé a intentar (ya soportamos el cifrado vacío). Si sigue fallando, usá foto JPG/PNG o completá a mano.'
                    : 'No se pudo leer el PDF. Probá de nuevo o completá a mano.';
            } elseif (! $this->parserPago->parsear($texto)->vacio) {
                $mensaje = 'Esto parece un recibo de Mercado Pago o transferencia bancaria, no una factura AFIP. Andá a Cobros o Pagos → Nuevo y subilo ahí.';
            } else {
                $mensaje = 'Se leyó texto, pero no alcanzó para reconocer una factura AFIP. Revisá que se vea CUIT, tipo e importe, o completá a mano.';
            }
        } else {
            $mensaje = 'Revisá los datos leídos abajo. Todavía no se guardó nada.';
        }

        $vista['diagnostico'] = [
            'caracteres' => $caracteres,
            'metodo' => $metodo,
            'tesseract' => $tesseractOk,
            'mensaje' => $mensaje,
        ];

        return $vista;
    }
}
