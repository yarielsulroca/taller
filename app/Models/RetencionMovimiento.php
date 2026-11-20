<?php

namespace App\Models;

use App\Domain\Economia\TipoRetencion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $movimiento_id
 * @property TipoRetencion $tipo
 * @property string $numero
 * @property int $monto_centavos
 */
#[Fillable(['movimiento_id', 'tipo', 'numero', 'monto_centavos'])]
class RetencionMovimiento extends Model
{
    protected $table = 'movimiento_retenciones';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoRetencion::class,
            'monto_centavos' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Movimiento, $this>
     */
    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class);
    }
}
