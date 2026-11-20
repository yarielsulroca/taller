<?php

namespace App\Models;

use App\Domain\Vencimientos\EstadoVencimiento;
use App\Domain\Vencimientos\OrigenVencimiento;
use App\Models\Concerns\ConBusqueda;
use Carbon\CarbonInterface;
use Database\Factories\VencimientoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $taller_id
 * @property OrigenVencimiento $origen
 * @property int|null $gasto_fijo_id
 * @property int|null $trabajador_id
 * @property string $concepto
 * @property int $monto_centavos
 * @property CarbonInterface $fecha_vencimiento
 * @property CarbonInterface|null $periodo_desde
 * @property CarbonInterface|null $periodo_hasta
 * @property EstadoVencimiento $estado
 * @property string $clave
 * @property int|null $movimiento_id
 * @property string|null $motivo_omision
 * @property int|null $resuelto_por
 * @property CarbonInterface|null $resuelto_en
 * @property string $busqueda
 * @property-read Taller $taller
 * @property-read GastoFijo|null $gastoFijo
 * @property-read Trabajador|null $trabajador
 * @property-read Movimiento|null $movimiento
 */
#[Fillable([
    'taller_id',
    'origen',
    'gasto_fijo_id',
    'trabajador_id',
    'concepto',
    'monto_centavos',
    'fecha_vencimiento',
    'periodo_desde',
    'periodo_hasta',
    'estado',
    'clave',
    'movimiento_id',
    'motivo_omision',
    'resuelto_por',
    'resuelto_en',
])]
class Vencimiento extends Model
{
    /** @use HasFactory<VencimientoFactory> */
    use ConBusqueda, HasFactory;

    protected $table = 'vencimientos';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'estado' => 'pendiente',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origen' => OrigenVencimiento::class,
            'estado' => EstadoVencimiento::class,
            'monto_centavos' => 'integer',
            'fecha_vencimiento' => 'date',
            'periodo_desde' => 'date',
            'periodo_hasta' => 'date',
            'resuelto_en' => 'datetime',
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
     * @return BelongsTo<GastoFijo, $this>
     */
    public function gastoFijo(): BelongsTo
    {
        return $this->belongsTo(GastoFijo::class);
    }

    /**
     * @return BelongsTo<Trabajador, $this>
     */
    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }

    /**
     * @return BelongsTo<Movimiento, $this>
     */
    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class);
    }

    public function textoBusqueda(): string
    {
        $this->loadMissing('trabajador');
        $trabajador = $this->getRelation('trabajador');

        return trim($this->concepto.' '.($trabajador instanceof Trabajador ? $trabajador->nombre : ''));
    }
}
