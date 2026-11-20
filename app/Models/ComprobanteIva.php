<?php

namespace App\Models;

use App\Domain\Economia\AlicuotaIva;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $comprobante_id
 * @property AlicuotaIva $alicuota
 * @property int $neto_centavos
 * @property int $iva_centavos
 * @property-read Comprobante $comprobante
 */
#[Fillable(['comprobante_id', 'alicuota', 'neto_centavos', 'iva_centavos'])]
class ComprobanteIva extends Model
{
    protected $table = 'comprobante_ivas';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'alicuota' => AlicuotaIva::class,
            'neto_centavos' => 'integer',
            'iva_centavos' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Comprobante, $this>
     */
    public function comprobante(): BelongsTo
    {
        return $this->belongsTo(Comprobante::class);
    }
}
