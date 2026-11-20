<?php

namespace App\Models;

use App\Domain\Economia\EstadoPago;
use App\Domain\Proveedores\CondicionPago;
use App\Models\Concerns\ConBusqueda;
use Carbon\CarbonInterface;
use Database\Factories\CompraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $taller_id
 * @property int $proveedor_id
 * @property int|null $orden_id
 * @property int|null $comprobante_id
 * @property CarbonInterface $fecha
 * @property CondicionPago $cond_pago
 * @property CarbonInterface|null $fecha_vencimiento
 * @property EstadoPago $estado_pago
 * @property int $neto_centavos
 * @property int $iva_centavos
 * @property int $total_centavos
 * @property int $pagado_centavos
 * @property string $busqueda
 * @property int $version
 * @property-read Taller $taller
 * @property-read Proveedor $proveedor
 * @property-read OrdenTrabajo|null $orden
 * @property-read Comprobante|null $comprobante
 * @property-read Collection<int, CompraItem> $items
 */
#[Fillable([
    'taller_id',
    'proveedor_id',
    'orden_id',
    'comprobante_id',
    'fecha',
    'cond_pago',
    'fecha_vencimiento',
    'estado_pago',
    'neto_centavos',
    'iva_centavos',
    'total_centavos',
    'pagado_centavos',
    'version',
])]
class Compra extends Model
{
    /** @use HasFactory<CompraFactory> */
    use ConBusqueda, HasFactory;

    protected $table = 'compras';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'estado_pago' => 'pendiente',
        'pagado_centavos' => 0,
        'version' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'fecha_vencimiento' => 'date',
            'cond_pago' => CondicionPago::class,
            'estado_pago' => EstadoPago::class,
            'neto_centavos' => 'integer',
            'iva_centavos' => 'integer',
            'total_centavos' => 'integer',
            'pagado_centavos' => 'integer',
            'version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Taller, $this>
     */
    public function taller(): BelongsTo
    {
        return $this->belongsTo(Taller::class);
    }

    /**
     * @return BelongsTo<Proveedor, $this>
     */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    /**
     * @return BelongsTo<OrdenTrabajo, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenTrabajo::class, 'orden_id');
    }

    /**
     * @return BelongsTo<Comprobante, $this>
     */
    public function comprobante(): BelongsTo
    {
        return $this->belongsTo(Comprobante::class);
    }

    /**
     * @return HasMany<CompraItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CompraItem::class);
    }

    /**
     * @return HasMany<Cuota, $this>
     */
    public function cuotas(): HasMany
    {
        return $this->hasMany(Cuota::class, 'referencia_id')
            ->where('referencia_tipo', 'compra');
    }

    public function textoBusqueda(): string
    {
        $this->loadMissing('proveedor');

        return trim(($this->proveedor->razon_social ?? '').' '.($this->proveedor->cuit ?? ''));
    }
}
