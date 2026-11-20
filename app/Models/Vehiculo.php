<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\ConBusqueda;
use Database\Factories\VehiculoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $patente
 * @property string $marca
 * @property string $modelo
 * @property int|null $anio
 * @property string|null $vin
 * @property string|null $motor
 * @property string|null $color
 * @property int $km_actual
 * @property int $cliente_id
 * @property string $busqueda
 * @property int $version
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Cliente $cliente
 * @property-read Collection<int, FotoVehiculo> $fotos
 * @property-read FotoVehiculo|null $portada
 */
#[Fillable([
    'patente',
    'marca',
    'modelo',
    'anio',
    'vin',
    'motor',
    'color',
    'km_actual',
    'cliente_id',
    'version',
])]
class Vehiculo extends Model
{
    /** @use HasFactory<VehiculoFactory> */
    use Archivable, ConBusqueda, HasFactory;

    protected $table = 'vehiculos';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'version' => 1,
        'km_actual' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'km_actual' => 'integer',
            'archived_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Cliente, $this>
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * @return HasMany<FotoVehiculo, $this>
     */
    public function fotos(): HasMany
    {
        return $this->hasMany(FotoVehiculo::class);
    }

    /**
     * @return HasOne<FotoVehiculo, $this>
     */
    public function portada(): HasOne
    {
        return $this->hasOne(FotoVehiculo::class)
            ->where('vista', 'delantera')
            ->whereNull('archived_at');
    }

    public function textoBusqueda(): string
    {
        $duenio = (string) ($this->cliente()->value('nombre') ?? '');

        return $this->patente.' '.$this->marca.' '.$this->modelo.' '.$duenio;
    }
}
