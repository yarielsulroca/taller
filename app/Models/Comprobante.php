<?php

namespace App\Models;

use App\Domain\Economia\EstadoComprobante;
use App\Domain\Economia\NaturalezaMovimiento;
use App\Domain\Economia\OrigenComprobante;
use App\Domain\Economia\TipoComprobante;
use App\Models\Concerns\ConBusqueda;
use Carbon\CarbonInterface;
use Database\Factories\ComprobanteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $taller_id
 * @property OrigenComprobante $origen
 * @property TipoComprobante $tipo
 * @property bool $es_fiscal
 * @property string $cuit_emisor
 * @property string $emisor_razon
 * @property string|null $receptor_razon
 * @property int|null $pto_venta
 * @property int|null $numero
 * @property string|null $cae
 * @property CarbonInterface $fecha
 * @property int $neto_centavos
 * @property int $iva_centavos
 * @property int $no_gravado_centavos
 * @property int $percepciones_centavos
 * @property int $total_centavos
 * @property NaturalezaMovimiento|null $naturaleza
 * @property EstadoComprobante $estado
 * @property string|null $archivo_path
 * @property string $busqueda
 * @property int $version
 * @property-read Taller $taller
 * @property-read Collection<int, ComprobanteIva> $ivas
 * @property-read Collection<int, OrdenTrabajo> $ordenes
 */
#[Fillable([
    'taller_id',
    'origen',
    'tipo',
    'es_fiscal',
    'cuit_emisor',
    'emisor_razon',
    'receptor_razon',
    'pto_venta',
    'numero',
    'cae',
    'fecha',
    'neto_centavos',
    'iva_centavos',
    'no_gravado_centavos',
    'percepciones_centavos',
    'total_centavos',
    'naturaleza',
    'estado',
    'archivo_path',
    'version',
])]
class Comprobante extends Model
{
    /** @use HasFactory<ComprobanteFactory> */
    use ConBusqueda, HasFactory;

    protected $table = 'comprobantes';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'estado' => 'pendiente',
        'es_fiscal' => false,
        'neto_centavos' => 0,
        'iva_centavos' => 0,
        'no_gravado_centavos' => 0,
        'percepciones_centavos' => 0,
        'version' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origen' => OrigenComprobante::class,
            'tipo' => TipoComprobante::class,
            'es_fiscal' => 'boolean',
            'fecha' => 'date',
            'naturaleza' => NaturalezaMovimiento::class,
            'estado' => EstadoComprobante::class,
            'neto_centavos' => 'integer',
            'iva_centavos' => 'integer',
            'no_gravado_centavos' => 'integer',
            'percepciones_centavos' => 'integer',
            'total_centavos' => 'integer',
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
     * @return HasMany<ComprobanteIva, $this>
     */
    public function ivas(): HasMany
    {
        return $this->hasMany(ComprobanteIva::class);
    }

    /**
     * @return BelongsToMany<OrdenTrabajo, $this>
     */
    public function ordenes(): BelongsToMany
    {
        return $this->belongsToMany(OrdenTrabajo::class, 'comprobante_ordenes', 'comprobante_id', 'orden_id');
    }

    public function textoBusqueda(): string
    {
        return $this->emisor_razon.' '.$this->cuit_emisor.' '.($this->receptor_razon ?? '').' '.($this->numero ?? '');
    }
}
