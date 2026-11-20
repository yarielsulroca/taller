<?php

namespace App\Models;

use Illuminate\Contracts\Filesystem\Cloud;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $movimiento_id
 * @property string $archivo_path
 * @property string $nombre_original
 * @property string $content_type
 */
#[Fillable(['movimiento_id', 'archivo_path', 'nombre_original', 'content_type'])]
class AdjuntoMovimiento extends Model
{
    protected $table = 'movimiento_adjuntos';

    /**
     * @return BelongsTo<Movimiento, $this>
     */
    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class);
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
