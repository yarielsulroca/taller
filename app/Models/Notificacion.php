<?php

namespace App\Models;

use App\Domain\Notificaciones\TipoNotificacion;
use App\Domain\Roles\Rol;
use Database\Factories\NotificacionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property TipoNotificacion $tipo
 * @property string $titulo
 * @property string $mensaje
 * @property string $severidad
 * @property string|null $referencia_tipo
 * @property int|null $referencia_id
 * @property string|null $rol_destino
 * @property int|null $usuario_id
 * @property bool $leida
 * @property Carbon|null $leida_en
 *
 * @method static Builder<static> visiblesPara(User $usuario)
 * @method static Builder<static> enBandeja()
 */
#[Fillable([
    'tipo',
    'titulo',
    'mensaje',
    'severidad',
    'referencia_tipo',
    'referencia_id',
    'rol_destino',
    'usuario_id',
    'leida',
    'leida_en',
])]
class Notificacion extends Model
{
    /** @use HasFactory<NotificacionFactory> */
    use HasFactory;

    protected $table = 'notificaciones';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'severidad' => 'aviso',
        'leida' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoNotificacion::class,
            'leida' => 'boolean',
            'leida_en' => 'datetime',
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
     * @param  Builder<static>  $consulta
     * @return Builder<static>
     */
    public function scopeVisiblesPara(Builder $consulta, User $usuario): Builder
    {
        $rolesEnum = $usuario->rolesDeTaller();
        $roles = array_map(fn (Rol $rol) => $rol->value, $rolesEnum);
        $tipos = array_map(
            fn (TipoNotificacion $tipo) => $tipo->value,
            TipoNotificacion::tiposVisiblesPara($rolesEnum),
        );

        return $consulta
            ->whereIn('tipo', $tipos === [] ? ['__ninguno__'] : $tipos)
            ->where(function (Builder $grupo) use ($usuario, $roles): void {
                $grupo->where('usuario_id', $usuario->id);

                if ($roles !== []) {
                    $grupo->orWhere(function (Builder $porRol) use ($roles): void {
                        $porRol->whereNull('usuario_id')->whereIn('rol_destino', $roles);
                    });
                }
            });
    }

    /**
     * Centro de notificaciones: no leídas siempre; leídas sólo unos días (config).
     * Las filas se conservan en la base como historial administrativo.
     *
     * @param  Builder<static>  $consulta
     * @return Builder<static>
     */
    public function scopeEnBandeja(Builder $consulta): Builder
    {
        $dias = max(1, (int) config('taller.notificaciones_leidas_dias', 7));
        $desde = now()->subDays($dias);

        return $consulta->where(function (Builder $grupo) use ($desde): void {
            $grupo->where('leida', false)
                ->orWhere(function (Builder $leidas) use ($desde): void {
                    $leidas->where('leida', true)
                        ->where(function (Builder $fecha) use ($desde): void {
                            $fecha->where('leida_en', '>=', $desde)
                                ->orWhere(function (Builder $sinFecha) use ($desde): void {
                                    $sinFecha->whereNull('leida_en')
                                        ->where('updated_at', '>=', $desde);
                                });
                        });
                });
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function vista(): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo->value,
            'titulo' => $this->titulo,
            'mensaje' => $this->mensaje,
            'severidad' => $this->severidad,
            'referencia_tipo' => $this->referencia_tipo,
            'referencia_id' => $this->referencia_id,
            'url' => $this->urlDestino(),
            'leida' => $this->leida,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * Ruta relativa al recurso del aviso (OT, vencimiento, cobro, etc.).
     */
    public function urlDestino(): ?string
    {
        if ($this->referencia_id === null) {
            return null;
        }

        return match ($this->referencia_tipo) {
            'orden' => route('ordenes.show', $this->referencia_id, absolute: false),
            'vencimiento' => route('vencimientos.index', [
                'pestania' => 'pendientes',
                'destacar' => $this->referencia_id,
            ], absolute: false),
            'comprobante' => route('facturacion.index', absolute: false),
            'movimiento' => route('pagos.index', absolute: false),
            'cuota' => route('cobros.index', absolute: false),
            default => match ($this->tipo) {
                TipoNotificacion::OtSinAsignar,
                TipoNotificacion::OtCambioEstado,
                TipoNotificacion::OtEnTrabajo,
                TipoNotificacion::CobroPendiente => route('ordenes.show', $this->referencia_id, absolute: false),
                TipoNotificacion::VencimientoPendiente => route('vencimientos.index', [
                    'pestania' => 'pendientes',
                    'destacar' => $this->referencia_id,
                ], absolute: false),
                TipoNotificacion::FacturaPendiente => route('facturacion.index', absolute: false),
                TipoNotificacion::AdelantoPendiente => route('pagos.index', absolute: false),
                TipoNotificacion::CuotaVencida => route('cobros.index', absolute: false),
            },
        };
    }
}
