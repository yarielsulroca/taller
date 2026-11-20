<?php

namespace App\Models;

use App\Domain\Ordenes\MomentoEvidencia;
use App\Models\Concerns\Archivable;
use Database\Factories\EvidenciaOTFactory;
use Illuminate\Contracts\Filesystem\Cloud;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $orden_id
 * @property int|null $item_id
 * @property MomentoEvidencia $momento
 * @property string $archivo_path
 * @property string $nombre_original
 * @property string $content_type
 * @property string|null $nota
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read OrdenTrabajo $orden
 * @property-read ItemOT|null $item
 */
#[Fillable([
    'orden_id',
    'item_id',
    'momento',
    'archivo_path',
    'nombre_original',
    'content_type',
    'nota',
])]
class EvidenciaOT extends Model
{
    /** @use HasFactory<EvidenciaOTFactory> */
    use Archivable, HasFactory;

    protected $table = 'ot_evidencias';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'momento' => MomentoEvidencia::class,
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<OrdenTrabajo, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenTrabajo::class, 'orden_id');
    }

    /**
     * @return BelongsTo<ItemOT, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemOT::class, 'item_id');
    }

    public function url(): string
    {
        $disco = Storage::getFacadeRoot()->disk('public');

        if (! $disco instanceof FilesystemAdapter && ! $disco instanceof Cloud) {
            throw new \LogicException('El disco public debe generar URLs.');
        }

        return $disco->url($this->archivo_path);
    }
}
