<?php

namespace App\Models;

use App\Domain\Vencimientos\PeriodicidadGasto;
use App\Models\Concerns\Archivable;
use App\Models\Concerns\ConBusqueda;
use Carbon\CarbonInterface;
use Database\Factories\GastoFijoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $taller_id
 * @property string $concepto
 * @property int $monto_estimado_centavos
 * @property PeriodicidadGasto $periodicidad
 * @property int $dia_vencimiento
 * @property CarbonInterface $inicio
 * @property CarbonInterface|null $fin
 * @property int $dias_aviso
 * @property int|null $rubro_id
 * @property string $busqueda
 * @property int $version
 * @property CarbonInterface|null $archived_at
 * @property-read Taller $taller
 * @property-read Rubro|null $rubro
 * @property-read Collection<int, Vencimiento> $vencimientos
 */
#[Fillable([
    'taller_id',
    'concepto',
    'monto_estimado_centavos',
    'periodicidad',
    'dia_vencimiento',
    'inicio',
    'fin',
    'dias_aviso',
    'rubro_id',
    'version',
])]
class GastoFijo extends Model
{
    /** @use HasFactory<GastoFijoFactory> */
    use Archivable, ConBusqueda, HasFactory;

    protected $table = 'gastos_fijos';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'dias_aviso' => 5,
        'version' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'periodicidad' => PeriodicidadGasto::class,
            'monto_estimado_centavos' => 'integer',
            'dia_vencimiento' => 'integer',
            'dias_aviso' => 'integer',
            'inicio' => 'date',
            'fin' => 'date',
            'archived_at' => 'datetime',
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
     * @return BelongsTo<Rubro, $this>
     */
    public function rubro(): BelongsTo
    {
        return $this->belongsTo(Rubro::class);
    }

    /**
     * @return HasMany<Vencimiento, $this>
     */
    public function vencimientos(): HasMany
    {
        return $this->hasMany(Vencimiento::class);
    }

    public function textoBusqueda(): string
    {
        return $this->concepto;
    }
}
