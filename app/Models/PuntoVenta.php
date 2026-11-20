<?php

namespace App\Models;

use Database\Factories\PuntoVentaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $taller_id
 * @property int $numero
 * @property string|null $alias
 * @property bool $activo
 *
 * @method static Builder<static> activos()
 */
#[Fillable(['taller_id', 'numero', 'alias', 'activo'])]
class PuntoVenta extends Model
{
    /** @use HasFactory<PuntoVentaFactory> */
    use HasFactory;

    protected $table = 'puntos_venta';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'activo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'activo' => 'boolean',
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
     * @param  Builder<static>  $consulta
     * @return Builder<static>
     */
    public function scopeActivos(Builder $consulta): Builder
    {
        return $consulta->where('activo', true);
    }

    /**
     * @return array<string, mixed>
     */
    public function vista(): array
    {
        return [
            'id' => $this->id,
            'numero' => $this->numero,
            'alias' => $this->alias,
            'activo' => $this->activo,
        ];
    }
}
