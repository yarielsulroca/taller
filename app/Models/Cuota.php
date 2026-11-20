<?php

namespace App\Models;

use App\Domain\Economia\EstadoCuota;
use App\Domain\Economia\OrigenCuota;
use Carbon\CarbonInterface;
use Database\Factories\CuotaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $taller_id
 * @property OrigenCuota $origen
 * @property string $referencia_tipo
 * @property int $referencia_id
 * @property int $numero
 * @property CarbonInterface $fecha_vencimiento
 * @property int $monto_centavos
 * @property int $monto_pagado_centavos
 * @property EstadoCuota $estado
 */
#[Fillable([
    'taller_id',
    'origen',
    'referencia_tipo',
    'referencia_id',
    'numero',
    'fecha_vencimiento',
    'monto_centavos',
    'monto_pagado_centavos',
    'estado',
])]
class Cuota extends Model
{
    /** @use HasFactory<CuotaFactory> */
    use HasFactory;

    protected $table = 'cuotas';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'estado' => 'pendiente',
        'monto_pagado_centavos' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origen' => OrigenCuota::class,
            'fecha_vencimiento' => 'date',
            'estado' => EstadoCuota::class,
            'monto_centavos' => 'integer',
            'monto_pagado_centavos' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Taller, $this>
     */
    public function taller(): BelongsTo
    {
        return $this->belongsTo(Taller::class);
    }

    public function saldoCentavos(): int
    {
        return max(0, $this->monto_centavos - $this->monto_pagado_centavos);
    }
}
