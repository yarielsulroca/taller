<?php

namespace App\Models;

use App\Domain\Catalogos\TipoRubro;
use App\Models\Concerns\Archivable;
use App\Models\Concerns\ConBusqueda;
use Database\Factories\RubroFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nombre
 * @property string $tipo
 * @property string $busqueda
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['nombre', 'tipo'])]
class Rubro extends Model
{
    /** @use HasFactory<RubroFactory> */
    use Archivable, ConBusqueda, HasFactory;

    protected $table = 'rubros';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoRubro::class,
            'archived_at' => 'datetime',
        ];
    }

    public function textoBusqueda(): string
    {
        return $this->nombre;
    }
}
