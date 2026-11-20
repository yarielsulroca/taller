<?php

namespace App\Models;

use App\Domain\Personal\PeriodicidadPago;
use App\Domain\Personal\TipoRemuneracion;
use App\Models\Concerns\Archivable;
use App\Models\Concerns\ConBusqueda;
use Database\Factories\TrabajadorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nombre
 * @property TipoRemuneracion $tipo_remuneracion
 * @property int|null $monto_periodo_centavos
 * @property int|null $valor_hora_centavos
 * @property string|null $porcentaje_comision
 * @property PeriodicidadPago $periodicidad_pago
 * @property string $busqueda
 * @property int $version
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $usuario
 */
#[Fillable([
    'nombre',
    'tipo_remuneracion',
    'monto_periodo_centavos',
    'valor_hora_centavos',
    'porcentaje_comision',
    'periodicidad_pago',
    'version',
])]
class Trabajador extends Model
{
    /** @use HasFactory<TrabajadorFactory> */
    use Archivable, ConBusqueda, HasFactory;

    protected $table = 'trabajadores';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'version' => 1,
        'periodicidad_pago' => 'mensual',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo_remuneracion' => TipoRemuneracion::class,
            'periodicidad_pago' => PeriodicidadPago::class,
            'monto_periodo_centavos' => 'integer',
            'valor_hora_centavos' => 'integer',
            'porcentaje_comision' => 'decimal:2',
            'archived_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    /**
     * @return HasOne<User, $this>
     */
    public function usuario(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function textoBusqueda(): string
    {
        return $this->nombre;
    }
}
