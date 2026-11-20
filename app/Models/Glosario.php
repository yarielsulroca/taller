<?php

namespace App\Models;

use Database\Factories\GlosarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $termino
 * @property string $clave
 * @property string|null $categoria
 * @property int $usos
 * @property bool $activo
 *
 * @method static Builder<static> activos()
 */
#[Fillable(['termino', 'clave', 'categoria', 'usos', 'activo'])]
class Glosario extends Model
{
    /** @use HasFactory<GlosarioFactory> */
    use HasFactory;

    protected $table = 'glosario';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'usos' => 1,
        'activo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'usos' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /**
     * @param  Builder<static>  $consulta
     * @return Builder<static>
     */
    public function scopeActivos(Builder $consulta): Builder
    {
        return $consulta->where('activo', true);
    }
}
