<?php

namespace App\Models;

use App\Domain\Fiscal\AmbienteArca;
use App\Domain\Fiscal\CondicionIva;
use App\Models\Concerns\Archivable;
use App\Models\Concerns\ConBusqueda;
use Database\Factories\TallerFactory;
use Illuminate\Contracts\Filesystem\Cloud;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $razon_social
 * @property string $cuit
 * @property CondicionIva $cond_iva
 * @property Carbon|null $cond_iva_desde
 * @property string|null $domicilio
 * @property Carbon|null $inicio_actividades
 * @property string|null $telefono
 * @property string|null $email
 * @property string|null $logo_path
 * @property string $busqueda
 * @property int $version
 * @property bool $arca_activa
 * @property AmbienteArca $arca_ambiente
 * @property string|null $arca_cuit
 * @property Carbon|null $arca_vence_el
 * @property string|null $arca_crt_path
 * @property string|null $arca_key_path
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, PuntoVenta> $puntosVenta
 */
#[Fillable([
    'razon_social',
    'cuit',
    'cond_iva',
    'cond_iva_desde',
    'domicilio',
    'inicio_actividades',
    'telefono',
    'email',
    'logo_path',
    'arca_activa',
    'arca_ambiente',
    'arca_cuit',
    'arca_vence_el',
    'arca_crt_path',
    'arca_key_path',
    'version',
])]
class Taller extends Model
{
    /** @use HasFactory<TallerFactory> */
    use Archivable, ConBusqueda, HasFactory;

    protected $table = 'talleres';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'version' => 1,
        'arca_activa' => false,
        'arca_ambiente' => 'homologacion',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cond_iva' => CondicionIva::class,
            'cond_iva_desde' => 'date',
            'inicio_actividades' => 'date',
            'arca_activa' => 'boolean',
            'arca_ambiente' => AmbienteArca::class,
            'arca_vence_el' => 'date',
            'archived_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    /**
     * @return HasMany<PuntoVenta, $this>
     */
    public function puntosVenta(): HasMany
    {
        return $this->hasMany(PuntoVenta::class);
    }

    public function textoBusqueda(): string
    {
        return $this->razon_social.' '.$this->cuit;
    }

    public function logoUrl(): ?string
    {
        if ($this->logo_path === null || $this->logo_path === '') {
            return null;
        }

        $disco = Storage::getFacadeRoot()->disk('public');

        if (! $disco instanceof FilesystemAdapter && ! $disco instanceof Cloud) {
            throw new \LogicException('El disco public debe generar URLs.');
        }

        return $disco->url($this->logo_path);
    }

    public function arcaDisponible(): bool
    {
        if (! $this->arca_activa || $this->arca_crt_path === null || $this->arca_key_path === null) {
            return false;
        }

        if ($this->arca_vence_el !== null && $this->arca_vence_el->lt(now()->startOfDay())) {
            return false;
        }

        return true;
    }

    /**
     * @return list<int>
     */
    public function puntosVentaActivos(): array
    {
        $numeros = [];

        foreach ($this->puntosVenta()->activos()->orderBy('numero')->get(['numero']) as $punto) {
            $numeros[] = $punto->numero;
        }

        return $numeros;
    }
}
