<?php

namespace App\Models;

use App\Domain\Ordenes\CanalAprobacion;
use App\Domain\Ordenes\EstadoOT;
use App\Models\Concerns\ConBusqueda;
use Carbon\CarbonInterface;
use Database\Factories\OrdenTrabajoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $taller_id
 * @property string $numero
 * @property int $vehiculo_id
 * @property int $cliente_id
 * @property int|null $empresa_id
 * @property int|null $mecanico_responsable_id
 * @property EstadoOT $estado
 * @property string $motivo
 * @property string|null $diagnostico
 * @property int $km_ingreso
 * @property CarbonInterface|null $presupuesto_vigente_hasta
 * @property string|null $aprobacion_quien
 * @property CanalAprobacion|null $aprobacion_canal
 * @property CarbonInterface|null $aprobacion_en
 * @property int|null $validado_por
 * @property CarbonInterface|null $validado_en
 * @property string|null $observaciones
 * @property int $total_centavos
 * @property string $busqueda
 * @property int $version
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Taller $taller
 * @property-read Vehiculo $vehiculo
 * @property-read Cliente $cliente
 * @property-read Empresa|null $empresa
 * @property-read Trabajador|null $mecanicoResponsable
 * @property-read Collection<int, ItemOT> $items
 * @property-read Collection<int, ParticipacionOT> $participaciones
 * @property-read Collection<int, EvidenciaOT> $evidencias
 * @property-read Collection<int, TransicionOT> $transiciones
 */
#[Fillable([
    'taller_id',
    'numero',
    'vehiculo_id',
    'cliente_id',
    'empresa_id',
    'mecanico_responsable_id',
    'estado',
    'motivo',
    'diagnostico',
    'km_ingreso',
    'presupuesto_vigente_hasta',
    'aprobacion_quien',
    'aprobacion_canal',
    'aprobacion_en',
    'validado_por',
    'validado_en',
    'observaciones',
    'total_centavos',
    'version',
])]
class OrdenTrabajo extends Model
{
    /** @use HasFactory<OrdenTrabajoFactory> */
    use ConBusqueda, HasFactory;

    protected $table = 'ordenes';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'estado' => 'iniciado',
        'total_centavos' => 0,
        'version' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoOT::class,
            'km_ingreso' => 'integer',
            'presupuesto_vigente_hasta' => 'date',
            'aprobacion_canal' => CanalAprobacion::class,
            'aprobacion_en' => 'datetime',
            'validado_en' => 'datetime',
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
     * @return BelongsTo<Vehiculo, $this>
     */
    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }

    /**
     * @return BelongsTo<Cliente, $this>
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * @return BelongsTo<Empresa, $this>
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    /**
     * @return BelongsTo<Trabajador, $this>
     */
    public function mecanicoResponsable(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class, 'mecanico_responsable_id');
    }

    /**
     * @return HasMany<ItemOT, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ItemOT::class, 'orden_id');
    }

    /**
     * @return HasMany<ParticipacionOT, $this>
     */
    public function participaciones(): HasMany
    {
        return $this->hasMany(ParticipacionOT::class, 'orden_id');
    }

    /**
     * @return HasMany<EvidenciaOT, $this>
     */
    public function evidencias(): HasMany
    {
        return $this->hasMany(EvidenciaOT::class, 'orden_id');
    }

    /**
     * @return HasMany<TransicionOT, $this>
     */
    public function transiciones(): HasMany
    {
        return $this->hasMany(TransicionOT::class, 'orden_id');
    }

    public function textoBusqueda(): string
    {
        $patente = (string) ($this->vehiculo()->value('patente') ?? '');
        $cliente = (string) ($this->cliente()->value('nombre') ?? '');
        $taller = (string) ($this->taller()->value('razon_social') ?? '');

        return $this->numero.' '.$patente.' '.$cliente.' '.$taller.' '.$this->motivo;
    }
}
