<?php

namespace App\Models;

use App\Domain\Ordenes\EstadoItem;
use App\Domain\Ordenes\OrigenPieza;
use App\Domain\Ordenes\TipoItem;
use Database\Factories\ItemOTFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $orden_id
 * @property TipoItem $tipo
 * @property string $descripcion
 * @property string $cantidad
 * @property int|null $precio_unitario_centavos
 * @property int $descuento_centavos
 * @property int|null $costo_unitario_centavos
 * @property int $subtotal_centavos
 * @property OrigenPieza|null $origen_pieza
 * @property EstadoItem $estado
 * @property string|null $motivo_no_realizado
 * @property int|null $mecanico_id
 * @property string|null $notas
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read OrdenTrabajo $orden
 * @property-read Trabajador|null $mecanico
 */
#[Fillable([
    'orden_id',
    'tipo',
    'descripcion',
    'cantidad',
    'precio_unitario_centavos',
    'descuento_centavos',
    'costo_unitario_centavos',
    'subtotal_centavos',
    'origen_pieza',
    'estado',
    'motivo_no_realizado',
    'mecanico_id',
    'notas',
])]
class ItemOT extends Model
{
    /** @use HasFactory<ItemOTFactory> */
    use HasFactory;

    protected $table = 'ot_items';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'estado' => 'pendiente',
        'descuento_centavos' => 0,
        'subtotal_centavos' => 0,
        'cantidad' => '1.00',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoItem::class,
            'origen_pieza' => OrigenPieza::class,
            'estado' => EstadoItem::class,
            'precio_unitario_centavos' => 'integer',
            'descuento_centavos' => 'integer',
            'costo_unitario_centavos' => 'integer',
            'subtotal_centavos' => 'integer',
            'mecanico_id' => 'integer',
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
     * @return BelongsTo<Trabajador, $this>
     */
    public function mecanico(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class, 'mecanico_id');
    }

    /**
     * @return HasMany<EvidenciaOT, $this>
     */
    public function evidencias(): HasMany
    {
        return $this->hasMany(EvidenciaOT::class, 'item_id');
    }
}
