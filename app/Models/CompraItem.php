<?php

namespace App\Models;

use App\Domain\Economia\AlicuotaIva;
use Database\Factories\CompraItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $compra_id
 * @property string $descripcion
 * @property string $cantidad
 * @property int $precio_unitario_centavos
 * @property AlicuotaIva $alicuota
 * @property int $neto_centavos
 * @property int $iva_centavos
 * @property int $subtotal_centavos
 * @property int|null $rubro_id
 * @property-read Compra $compra
 */
#[Fillable([
    'compra_id',
    'descripcion',
    'cantidad',
    'precio_unitario_centavos',
    'alicuota',
    'neto_centavos',
    'iva_centavos',
    'subtotal_centavos',
    'rubro_id',
])]
class CompraItem extends Model
{
    /** @use HasFactory<CompraItemFactory> */
    use HasFactory;

    protected $table = 'compra_items';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'alicuota' => AlicuotaIva::class,
            'precio_unitario_centavos' => 'integer',
            'neto_centavos' => 'integer',
            'iva_centavos' => 'integer',
            'subtotal_centavos' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Compra, $this>
     */
    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }

    /**
     * @return BelongsTo<Rubro, $this>
     */
    public function rubro(): BelongsTo
    {
        return $this->belongsTo(Rubro::class);
    }
}
