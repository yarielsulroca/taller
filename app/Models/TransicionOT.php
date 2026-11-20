<?php

namespace App\Models;

use App\Domain\Ordenes\EstadoOT;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $orden_id
 * @property int|null $user_id
 * @property EstadoOT $desde
 * @property EstadoOT $hacia
 * @property string|null $motivo
 * @property Carbon|null $created_at
 * @property-read OrdenTrabajo $orden
 * @property-read User|null $usuario
 */
#[Fillable([
    'orden_id',
    'user_id',
    'desde',
    'hacia',
    'motivo',
    'created_at',
])]
class TransicionOT extends Model
{
    public $timestamps = false;

    protected $table = 'ot_transiciones';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'desde' => EstadoOT::class,
            'hacia' => EstadoOT::class,
            'created_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
