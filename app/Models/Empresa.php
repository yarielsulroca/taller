<?php

namespace App\Models;

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\FormaJuridica;
use App\Domain\Fiscal\TipoPersona;
use App\Models\Concerns\Archivable;
use App\Models\Concerns\ConBusqueda;
use Database\Factories\EmpresaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $razon_social
 * @property string $cuit
 * @property string $cond_iva
 * @property string $tipo_persona
 * @property string|null $forma_juridica
 * @property string|null $telefono
 * @property string|null $email
 * @property string|null $direccion
 * @property string $busqueda
 * @property int $version
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Cliente> $clientes
 */
#[Fillable([
    'razon_social',
    'cuit',
    'cond_iva',
    'tipo_persona',
    'forma_juridica',
    'telefono',
    'email',
    'direccion',
    'version',
])]
class Empresa extends Model
{
    /** @use HasFactory<EmpresaFactory> */
    use Archivable, ConBusqueda, HasFactory;

    protected $table = 'empresas';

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
            'cond_iva' => CondicionIva::class,
            'tipo_persona' => TipoPersona::class,
            'forma_juridica' => FormaJuridica::class,
            'archived_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    /**
     * @return HasMany<Cliente, $this>
     */
    public function clientes(): HasMany
    {
        return $this->hasMany(Cliente::class);
    }

    public function textoBusqueda(): string
    {
        return $this->razon_social.' '.$this->cuit;
    }
}
