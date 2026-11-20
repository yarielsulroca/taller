<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\PeriodoCerradoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $taller_id
 * @property CarbonInterface $desde
 * @property CarbonInterface $hasta
 * @property int $cerrado_por
 * @property CarbonInterface $cerrado_en
 * @property string|null $motivo
 * @property int|null $reabierto_por
 * @property CarbonInterface|null $reabierto_en
 * @property-read Taller $taller
 * @property-read User $cerradoPor
 * @property-read User|null $reabiertoPor
 *
 * @method static Builder<static> vigentes()
 */
#[Fillable([
    'taller_id',
    'desde',
    'hasta',
    'cerrado_por',
    'cerrado_en',
    'motivo',
    'reabierto_por',
    'reabierto_en',
])]
class PeriodoCerrado extends Model
{
    /** @use HasFactory<PeriodoCerradoFactory> */
    use HasFactory;

    protected $table = 'periodos_cerrados';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'desde' => 'date',
            'hasta' => 'date',
            'cerrado_en' => 'datetime',
            'reabierto_en' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function cerradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reabiertoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reabierto_por');
    }

    /**
     * @param  Builder<static>  $consulta
     * @return Builder<static>
     */
    public function scopeVigentes(Builder $consulta): Builder
    {
        return $consulta->whereNull('reabierto_en');
    }

    public function estaVigente(): bool
    {
        return $this->reabierto_en === null;
    }
}
