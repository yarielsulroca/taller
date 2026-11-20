<?php

namespace App\Models;

use Database\Factories\ParticipacionOTFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $orden_id
 * @property int $trabajador_id
 * @property Carbon|null $desde
 * @property Carbon|null $hasta
 * @property string|null $horas
 * @property string|null $notas
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read OrdenTrabajo $orden
 * @property-read Trabajador $trabajador
 */
#[Fillable([
    'orden_id',
    'trabajador_id',
    'desde',
    'hasta',
    'horas',
    'notas',
])]
class ParticipacionOT extends Model
{
    /** @use HasFactory<ParticipacionOTFactory> */
    use HasFactory;

    protected $table = 'ot_participaciones';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'desde' => 'datetime',
            'hasta' => 'datetime',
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
    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }
}
