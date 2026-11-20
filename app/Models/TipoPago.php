<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\ConBusqueda;
use Database\Factories\TipoPagoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nombre
 * @property array<string, mixed>|null $schema_extra
 * @property string $busqueda
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['nombre', 'schema_extra'])]
class TipoPago extends Model
{
    /** @use HasFactory<TipoPagoFactory> */
    use Archivable, ConBusqueda, HasFactory;

    protected $table = 'tipos_pago';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schema_extra' => 'array',
            'archived_at' => 'datetime',
        ];
    }

    public function textoBusqueda(): string
    {
        return $this->nombre;
    }
}
