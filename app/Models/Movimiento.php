<?php

namespace App\Models;

use App\Domain\Economia\EstadoMovimiento;
use App\Domain\Economia\MedioPago;
use App\Domain\Economia\NaturalezaMovimiento;
use App\Domain\Economia\SignoMovimiento;
use App\Models\Concerns\ConBusqueda;
use Carbon\CarbonInterface;
use Database\Factories\MovimientoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $taller_id
 * @property CarbonInterface $fecha
 * @property SignoMovimiento $signo
 * @property NaturalezaMovimiento $naturaleza
 * @property int $monto_centavos
 * @property int $retenciones_centavos
 * @property MedioPago $medio
 * @property EstadoMovimiento $estado
 * @property int|null $cliente_id
 * @property int|null $proveedor_id
 * @property int|null $trabajador_id
 * @property int|null $orden_id
 * @property int|null $comprobante_id
 * @property int|null $compra_id
 * @property int|null $rubro_id
 * @property int|null $tipo_pago_id
 * @property bool $es_adelanto
 * @property int|null $descontado_en_id
 * @property string|null $observaciones
 * @property string $busqueda
 * @property int $version
 * @property-read Taller $taller
 * @property-read Cliente|null $cliente
 * @property-read Proveedor|null $proveedor
 * @property-read Trabajador|null $trabajador
 * @property-read OrdenTrabajo|null $orden
 * @property-read Collection<int, AdjuntoMovimiento> $adjuntos
 * @property-read Collection<int, Imputacion> $imputaciones
 * @property-read Collection<int, RetencionMovimiento> $retenciones
 */
#[Fillable([
    'taller_id',
    'fecha',
    'signo',
    'naturaleza',
    'monto_centavos',
    'retenciones_centavos',
    'medio',
    'estado',
    'cliente_id',
    'proveedor_id',
    'trabajador_id',
    'orden_id',
    'comprobante_id',
    'compra_id',
    'rubro_id',
    'tipo_pago_id',
    'es_adelanto',
    'descontado_en_id',
    'observaciones',
    'version',
])]
class Movimiento extends Model
{
    /** @use HasFactory<MovimientoFactory> */
    use ConBusqueda, HasFactory;

    protected $table = 'movimientos';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'estado' => 'pendiente',
        'es_adelanto' => false,
        'retenciones_centavos' => 0,
        'version' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'signo' => SignoMovimiento::class,
            'naturaleza' => NaturalezaMovimiento::class,
            'medio' => MedioPago::class,
            'estado' => EstadoMovimiento::class,
            'monto_centavos' => 'integer',
            'retenciones_centavos' => 'integer',
            'es_adelanto' => 'boolean',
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
     * @return BelongsTo<Cliente, $this>
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * @return BelongsTo<Proveedor, $this>
     */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    /**
     * @return BelongsTo<Trabajador, $this>
     */
    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }

    /**
     * @return BelongsTo<OrdenTrabajo, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenTrabajo::class, 'orden_id');
    }

    /**
     * @return BelongsTo<Compra, $this>
     */
    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }

    /**
     * @return HasMany<AdjuntoMovimiento, $this>
     */
    public function adjuntos(): HasMany
    {
        return $this->hasMany(AdjuntoMovimiento::class);
    }

    /**
     * @return HasMany<Imputacion, $this>
     */
    public function imputaciones(): HasMany
    {
        return $this->hasMany(Imputacion::class);
    }

    /**
     * @return HasMany<RetencionMovimiento, $this>
     */
    public function retenciones(): HasMany
    {
        return $this->hasMany(RetencionMovimiento::class);
    }

    /**
     * Efectivo más certificados de retención: lo que se imputa contra cuotas y documentos (RN-129).
     */
    public function imputadoCentavos(): int
    {
        return $this->monto_centavos + $this->retenciones_centavos;
    }

    public function textoBusqueda(): string
    {
        $this->loadMissing(['cliente', 'proveedor', 'trabajador']);

        $cliente = $this->relationLoaded('cliente') ? $this->getRelation('cliente') : null;
        $proveedor = $this->relationLoaded('proveedor') ? $this->getRelation('proveedor') : null;
        $trabajador = $this->relationLoaded('trabajador') ? $this->getRelation('trabajador') : null;

        return trim(
            ($cliente instanceof Cliente ? $cliente->nombre : '').' '
            .($proveedor instanceof Proveedor ? $proveedor->razon_social : '').' '
            .($trabajador instanceof Trabajador ? $trabajador->nombre : '').' '
            .($this->observaciones ?? ''),
        );
    }
}
