<?php

namespace App\Models;

use App\Domain\Fiscal\CondicionIva;
use App\Domain\Fiscal\FormaJuridica;
use App\Domain\Fiscal\TipoPersona;
use App\Domain\Proveedores\CondicionPago;
use App\Models\Concerns\Archivable;
use App\Models\Concerns\ConBusqueda;
use Database\Factories\ProveedorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $razon_social
 * @property string $cuit
 * @property string $tipo_persona
 * @property string|null $forma_juridica
 * @property string|null $telefono
 * @property string|null $email
 * @property string $cond_pago
 * @property CondicionIva|null $cond_iva
 * @property string $busqueda
 * @property int $version
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'razon_social',
    'cuit',
    'tipo_persona',
    'forma_juridica',
    'telefono',
    'email',
    'cond_pago',
    'cond_iva',
    'version',
])]
class Proveedor extends Model
{
    /** @use HasFactory<ProveedorFactory> */
    use Archivable, ConBusqueda, HasFactory;

    protected $table = 'proveedores';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'version' => 1,
        'cond_pago' => 'contado',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo_persona' => TipoPersona::class,
            'forma_juridica' => FormaJuridica::class,
            'cond_pago' => CondicionPago::class,
            'cond_iva' => CondicionIva::class,
            'archived_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function textoBusqueda(): string
    {
        return $this->razon_social.' '.$this->cuit;
    }
}
