<?php

namespace App\Domain\Ocr;

interface ExtractorTexto
{
    public function extraer(string $ruta, string $mime): string;
}
