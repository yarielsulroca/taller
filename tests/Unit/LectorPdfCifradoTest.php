<?php

use App\Support\Ocr\LectorPdfCifrado;

it('detecta el cifrado Standard en un PDF AFIP', function () {
    $ruta = 'C:\\Users\\sulro\\Downloads\\27963709973_011_00001_00000038.pdf';

    if (! is_file($ruta)) {
        $this->markTestSkipped('No hay PDF AFIP de prueba en Downloads.');
    }

    $lector = new LectorPdfCifrado;
    $binario = file_get_contents($ruta);

    expect($lector->estaCifrado($binario))->toBeTrue();

    $texto = $lector->extraer($ruta);

    expect($texto)->toContain('FACTURA')
        ->and($texto)->toContain('27963709973')
        ->and(mb_strlen($texto))->toBeGreaterThan(200);
});
