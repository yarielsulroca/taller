<?php

namespace App\Support\Ocr;

use App\Domain\Ocr\ExtractorTexto;
use Illuminate\Support\Facades\Process;

final class ExtractorTextoComprobante implements ExtractorTexto
{
    private string $ultimoMetodo = 'vacio';

    public function __construct(private LectorPdfCifrado $pdfCifrado = new LectorPdfCifrado) {}

    public function ultimoMetodo(): string
    {
        return $this->ultimoMetodo;
    }

    public function tesseractDisponible(): bool
    {
        return $this->binarioTesseract() !== null;
    }

    public function extraer(string $ruta, string $mime): string
    {
        $this->ultimoMetodo = 'vacio';
        $esPdf = str_contains($mime, 'pdf') || str_ends_with(strtolower($ruta), '.pdf');
        $texto = '';

        if ($esPdf) {
            $binario = @file_get_contents($ruta);

            if (is_string($binario) && $this->pdfCifrado->estaCifrado($binario)) {
                $texto = $this->pdfCifrado->extraer($ruta);

                if (mb_strlen(trim($texto)) >= 40) {
                    $this->ultimoMetodo = 'pdf_cifrado';

                    return $texto;
                }
            }

            $texto = $this->desdePdfPlano($ruta);

            if ($this->textoPdfUtil($texto)) {
                $this->ultimoMetodo = 'pdf';

                return $texto;
            }

            // PDF tipo "imprimir a PDF" (vectores / metadatos basura): rasterizar y OCR.
            $ocrPdf = $this->desdePdfRasterizado($ruta);

            if (trim($ocrPdf) !== '') {
                $this->ultimoMetodo = 'pdf_raster';

                return $ocrPdf;
            }
        }

        $ocr = $this->desdeTesseract($ruta);

        if (trim($ocr) !== '') {
            $this->ultimoMetodo = 'tesseract';

            return $ocr;
        }

        if ($esPdf && trim($texto) !== '') {
            $this->ultimoMetodo = 'pdf_corto';

            return $texto;
        }

        return '';
    }

    private function desdePdfRasterizado(string $ruta): string
    {
        $python = $this->binarioPython();
        $script = base_path('scripts/pdf_a_png.py');

        if ($python === null || ! is_file($script)) {
            return '';
        }

        $png = storage_path('app/ocr_pdf_'.uniqid('', true).'.png');

        try {
            $comando = $python === 'py'
                ? ['py', '-3.12', $script, $ruta, '--out', $png]
                : [$python, $script, $ruta, '--out', $png];

            $resultado = Process::timeout(90)->run($comando);

            if (! $resultado->successful() || ! is_file($png)) {
                return '';
            }

            return $this->desdeTesseract($png);
        } finally {
            if (is_file($png)) {
                @unlink($png);
            }
        }
    }

    private function binarioPython(): ?string
    {
        $configurado = config('taller.python_cmd');

        $candidatos = array_filter([
            is_string($configurado) && $configurado !== '' ? $configurado : null,
            'py',
            'python',
            'python3',
        ]);

        foreach ($candidatos as $candidato) {
            $args = $candidato === 'py'
                ? ['py', '-3.12', '-c', 'import pypdfium2']
                : [$candidato, '-c', 'import pypdfium2'];

            $prueba = Process::timeout(15)->run($args);

            if ($prueba->successful()) {
                return $candidato;
            }
        }

        return null;
    }

    private function textoPdfUtil(string $texto): bool
    {
        $plano = mb_strtolower(trim($texto));

        if ($plano === '' || mb_strlen($plano) < 80) {
            return false;
        }

        // "Microsoft Print to PDF" deja metadatos sin el contenido real.
        if (str_contains($plano, 'microsoft: print to pdf') || str_contains($plano, 'microsoft print to pdf')) {
            return false;
        }

        foreach (['importe', 'transferencia', 'factura', 'cuit', 'total', 'cae', 'mercado', 'comprobante', 'iva'] as $senal) {
            if (str_contains($plano, $senal)) {
                return true;
            }
        }

        return mb_strlen($plano) >= 400;
    }

    private function desdePdfPlano(string $ruta): string
    {
        $binario = @file_get_contents($ruta);

        if (! is_string($binario) || $binario === '') {
            return '';
        }

        $textos = [];

        if (preg_match_all('/\((?:\\\\.|[^\\\\)]){2,}\)/', $binario, $literales) > 0) {
            foreach ($literales[0] as $cadena) {
                $valor = stripcslashes(substr($cadena, 1, -1));
                if ($this->pareceTextoUtil($valor)) {
                    $textos[] = $valor;
                }
            }
        }

        if (preg_match_all('/stream\s*\r?\n(.*?)\r?\nendstream/s', $binario, $bloques) > 0) {
            foreach ($bloques[1] as $stream) {
                $chunk = $this->inflar($stream);

                if (preg_match_all('/\((?:\\\\.|[^\\\\)])*\)/', $chunk, $cadenas) > 0) {
                    foreach ($cadenas[0] as $cadena) {
                        $valor = stripcslashes(substr($cadena, 1, -1));
                        if ($this->pareceTextoUtil($valor)) {
                            $textos[] = $valor;
                        }
                    }
                }

                if (preg_match_all('/\((?:\\\\.|[^\\\\)])*\)\s*Tj/i', $chunk, $ops) > 0) {
                    foreach ($ops[0] as $op) {
                        if (preg_match('/^\((.*)\)\s*Tj$/is', $op, $m) === 1) {
                            $valor = stripcslashes($m[1]);
                            if ($this->pareceTextoUtil($valor)) {
                                $textos[] = $valor;
                            }
                        }
                    }
                }
            }
        }

        return implode("\n", array_values(array_unique($textos)));
    }

    private function inflar(string $stream): string
    {
        foreach ([@gzuncompress($stream), @gzinflate($stream), @gzinflate(substr($stream, 2))] as $candidato) {
            if (is_string($candidato) && $candidato !== '') {
                return $candidato;
            }
        }

        return $stream;
    }

    private function pareceTextoUtil(string $valor): bool
    {
        $valor = trim($valor);

        if ($valor === '' || mb_strlen($valor) < 2) {
            return false;
        }

        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $valor) === 1) {
            return false;
        }

        return preg_match('/[A-Za-zÁÉÍÓÚáéíóúñÑ0-9$]/u', $valor) === 1;
    }

    private function desdeTesseract(string $ruta): string
    {
        $binario = $this->binarioTesseract();

        if ($binario === null) {
            return '';
        }

        foreach (['spa', 'eng'] as $idioma) {
            $resultado = Process::timeout(60)->run([
                $binario,
                $ruta,
                'stdout',
                '-l',
                $idioma,
                '--psm',
                '6',
            ]);

            if ($resultado->successful() && trim($resultado->output()) !== '') {
                return $resultado->output();
            }
        }

        return '';
    }

    private function binarioTesseract(): ?string
    {
        $configurado = config('taller.tesseract_cmd');

        $candidatos = array_filter([
            is_string($configurado) && $configurado !== '' ? $configurado : null,
            'tesseract',
            'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
        ]);

        foreach ($candidatos as $candidato) {
            $prueba = Process::timeout(5)->run([$candidato, '--version']);

            if ($prueba->successful()) {
                return $candidato;
            }
        }

        return null;
    }
}
