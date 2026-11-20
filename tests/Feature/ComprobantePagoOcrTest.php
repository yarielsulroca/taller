<?php

use App\Domain\Ocr\ExtractorTexto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('devuelve preview de comprobante de pago sin guardar movimiento', function () {
    Storage::fake('local');
    $usuario = User::factory()->create();
    $texto = <<<'TXT'
    mercado pago
    Comprobante de transferencia
    29/octubre/2026 a las 16:26.
    $ 1.483.470
    Motivo: Varios
    N.º de operación de Mercado Pago
    186725279812
    TXT;

    $this->app->instance(ExtractorTexto::class, new class($texto) implements ExtractorTexto
    {
        public function __construct(private string $texto) {}

        public function extraer(string $ruta, string $mime): string
        {
            return $this->texto;
        }
    });

    $this->actingAs($usuario)
        ->post(route('cobros.ocr'), [
            'archivo' => UploadedFile::fake()->create('mp.jpg', 20, 'image/jpeg'),
        ])
        ->assertOk()
        ->assertJsonPath('vacio', false)
        ->assertJsonPath('medio', 'mercado_pago')
        ->assertJsonPath('monto', '1483470.00')
        ->assertJsonPath('fecha', '2026-10-29')
        ->assertJsonPath('operacion', '186725279812');
});

it('niega el OCR de pago al mecánico puro', function () {
    $usuario = User::factory()->mecanico()->create();

    $this->actingAs($usuario)
        ->post(route('pagos.ocr'), [
            'archivo' => UploadedFile::fake()->create('mp.jpg', 20, 'image/jpeg'),
        ])
        ->assertForbidden();
});
