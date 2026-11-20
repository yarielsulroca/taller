<?php

namespace App\Models;

use App\Domain\Vehiculos\VistaFoto;
use App\Models\Concerns\Archivable;
use Database\Factories\FotoVehiculoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $vehiculo_id
 * @property VistaFoto $vista
 * @property string $archivo_path
 * @property string $nombre_original
 * @property string $content_type
 * @property string|null $nota
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Vehiculo $vehiculo
 */
#[Fillable([
    'vehiculo_id',
    'vista',
    'archivo_path',
    'nombre_original',
    'content_type',
    'nota',
])]
class FotoVehiculo extends Model
{
    /** @use HasFactory<FotoVehiculoFactory> */
    use Archivable, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vista' => VistaFoto::class,
            'archived_at' => 'datetime',
        ];
    }

    protected $table = 'fotos_vehiculo';

    /**
     * @return BelongsTo<Vehiculo, $this>
     */
    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }

    public function url(): string
    {
        $disco = Storage::getFacadeRoot()->disk('public');

        if (! $disco instanceof FilesystemAdapter) {
            throw new \LogicException('El disco public debe generar URLs.');
        }

        return $disco->url($this->archivo_path);
    }
}
