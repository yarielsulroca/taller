<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $movimiento_id
 * @property int|null $cuota_id
 * @property int|null $compra_id
 * @property int|null $orden_id
 * @property int $monto_centavos
 */
#[Fillable(['movimiento_id', 'cuota_id', 'compra_id', 'orden_id', 'monto_centavos'])]
class Imputacion extends Model
{
    protected $table = 'imputaciones';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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
