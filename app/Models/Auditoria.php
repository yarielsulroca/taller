<?php

namespace App\Models;

use App\Domain\Auditoria\AccionAuditoria;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro append-only. No se actualiza ni se borra desde la app (RN-094).
 *
 * @property int $id
 * @property int|null $usuario_id
 * @property list<string>|null $roles
 * @property AccionAuditoria $accion
 * @property string $entidad
 * @property int|null $entidad_id
 * @property array<string, mixed>|null $datos_antes
 * @property array<string, mixed>|null $datos_despues
 * @property string|null $motivo
 * @property string|null $metodo
 * @property string|null $ruta
 * @property int|null $status_http
 * @property int|null $duracion_ms
 * @property CarbonInterface|null $created_at
 * @property-read User|null $usuario
 */
#[Fillable([
    'usuario_id',
    'roles',
    'accion',
    'entidad',
    'entidad_id',
    'datos_antes',
    'datos_despues',
    'motivo',
    'metodo',
    'ruta',
    'status_http',
    'duracion_ms',
    'created_at',
])]
class Auditoria extends Model
{
    public $timestamps = false;

    protected $table = 'auditoria';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accion' => AccionAuditoria::class,
            'roles' => 'array',
            'datos_antes' => 'array',
            'datos_despues' => 'array',
            'status_http' => 'integer',
            'duracion_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function vista(): array
    {
        return [
            'id' => $this->id,
            'usuario' => $this->usuario?->name,
            'usuario_email' => $this->usuario?->email,
            'roles' => $this->roles ?? [],
            'accion' => $this->accion->value,
            'accion_etiqueta' => $this->accion->etiqueta(),
            'entidad' => $this->entidad,
            'entidad_id' => $this->entidad_id,
            'motivo' => $this->motivo,
            'metodo' => $this->metodo,
            'ruta' => $this->ruta,
            'status_http' => $this->status_http,
            'duracion_ms' => $this->duracion_ms,
            'datos_antes' => $this->datos_antes,
            'datos_despues' => $this->datos_despues,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
