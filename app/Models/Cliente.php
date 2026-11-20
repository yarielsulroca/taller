<?php

namespace App\Models;

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\FormaJuridica;
use App\Domain\Fiscal\TipoDocumento;
use App\Domain\Fiscal\TipoPersona;
use App\Models\Concerns\Archivable;
use App\Models\Concerns\ConBusqueda;
use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nombre
 * @property string $tipo_doc
 * @property string $nro_doc
 * @property string|null $telefono
 * @property string|null $email
 * @property string $cond_iva
 * @property string $tipo_persona
 * @property string|null $forma_juridica
 * @property int|null $empresa_id
 * @property string $busqueda
 * @property int $version
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Empresa|null $empresa
 * @property-read Collection<int, Vehiculo> $vehiculos
 */
#[Fillable([
    'nombre',
    'tipo_doc',
    'nro_doc',
    'telefono',
    'email',
    'cond_iva',
    'tipo_persona',
    'forma_juridica',
    'empresa_id',
    'version',
])]
class Cliente extends Model
{
    /** @use HasFactory<ClienteFactory> */
    use Archivable, ConBusqueda, HasFactory;

    protected $table = 'clientes';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'version' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo_doc' => TipoDocumento::class,
            'cond_iva' => CondicionIva::class,
            'tipo_persona' => TipoPersona::class,
            'forma_juridica' => FormaJuridica::class,
            'archived_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Empresa, $this>
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    /**
     * @return HasMany<Vehiculo, $this>
     */
    public function vehiculos(): HasMany
    {
        return $this->hasMany(Vehiculo::class);
    }

    public function textoBusqueda(): string
    {
        $empresa = '';

        if ($this->empresa_id !== null) {
            $empresa = (string) ($this->empresa()->value('razon_social') ?? '');
        }

        return $this->nombre.' '.$this->nro_doc.' '.$empresa;
    }
}
