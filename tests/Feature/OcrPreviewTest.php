<?php

use App\Domain\Fiscal\Cuit;
use App\Domain\Ocr\ExtractorTexto;
use App\Models\Comprobante;
use App\Models\Taller;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('devuelve el preview OCR sin guardar el comprobante', function () {
    Storage::fake('local');
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $cuit = Cuit::deEntero(11_223_344)->numero;
    $texto = "CUIT: {$cuit}\nFACTURA C\nImporte Total: \$ 1.210,00\nFecha de Emisión: 02/11/2026";

    $this->app->instance(ExtractorTexto::class, new class($texto) implements ExtractorTexto
    {
        public function __construct(private string $texto) {}

        public function extraer(string $ruta, string $mime): string
        {
            return $this->texto;
        }
    });

    $this->actingAs($usuario)
        ->post(route('facturacion.ocr'), [
            'archivo' => UploadedFile::fake()->create('factura.jpg', 20, 'image/jpeg'),
            'taller_id' => $taller->id,
        ])
        ->assertOk()
        ->assertJsonPath('vacio', false)
        ->assertJsonPath('cuit_emisor', $cuit)
        ->assertJsonPath('tipo', 'factura_c')
        ->assertJsonPath('total', '1210.00')
        ->assertJsonPath('origen_sugerido', 'proveedor')
        ->assertJsonPath('diagnostico.mensaje', 'Revisá los datos leídos abajo. Todavía no se guardó nada.');

    expect(Comprobante::query()->count())->toBe(0);
});

it('sugiere venta cuando el CUIT leído es el del taller', function () {
    Storage::fake('local');
    $usuario = User::factory()->create();
    $taller = Taller::factory()->create();
    $texto = "CUIT: {$taller->cuit}\nFACTURA C\nImporte Total: \$ 500,00\nFecha de Emisión: 02/11/2026";

    $this->app->instance(ExtractorTexto::class, new class($texto) implements ExtractorTexto
    {
        public function __construct(private string $texto) {}

        public function extraer(string $ruta, string $mime): string
        {
            return $this->texto;
        }
    });

    $this->actingAs($usuario)
        ->post(route('facturacion.ocr'), [
            'archivo' => UploadedFile::fake()->create('venta.jpg', 20, 'image/jpeg'),
            'taller_id' => $taller->id,
        ])
        ->assertOk()
        ->assertJsonPath('vacio', false)
        ->assertJsonPath('origen_sugerido', 'taller');
});

it('deja el preview vacío si el texto no parece un comprobante', function () {
    $usuario = User::factory()->create();

    $this->app->instance(ExtractorTexto::class, new class implements ExtractorTexto
    {
        public function extraer(string $ruta, string $mime): string
        {
            return 'nieve ruido basura';
        }
    });

    $this->actingAs($usuario)
        ->post(route('facturacion.ocr'), [
            'archivo' => UploadedFile::fake()->create('foto.jpg', 20, 'image/jpeg'),
        ])
        ->assertOk()
        ->assertJsonPath('vacio', true)
        ->assertJsonPath('cuit_emisor', null)
        ->assertJsonPath('diagnostico.caracteres', 18);

    expect(Comprobante::query()->count())->toBe(0);
});

it('niega el OCR al mecánico puro', function () {
    $usuario = User::factory()->mecanico()->create();

    $this->actingAs($usuario)
        ->post(route('facturacion.ocr'), [
            'archivo' => UploadedFile::fake()->create('factura.jpg', 20, 'image/jpeg'),
        ])
        ->assertForbidden();
});
