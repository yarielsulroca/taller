<?php

namespace App\Models;

use App\Domain\Roles\Permisos;
use App\Domain\Roles\Rol;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property CarbonInterface|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property list<string> $roles
 * @property int|null $trabajador_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Trabajador|null $trabajador
 */
#[Fillable(['name', 'email', 'password', 'roles', 'trabajador_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'roles' => '[]',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'roles' => 'array',
        ];
    }

    /**
     * @return list<Rol>
     */
    public function rolesDeTaller(): array
    {
        $roles = [];

        foreach ($this->roles ?? [] as $rol) {
            $convertido = Rol::tryFrom($rol);

            if ($convertido instanceof Rol) {
                $roles[] = $convertido;
            }
        }

        return $roles;
    }

    public function puede(Rol ...$roles): bool
    {
        return Permisos::puede($this->rolesDeTaller(), ...$roles);
    }

    public function puedeVerImportes(): bool
    {
        return Permisos::puedeVerImportes($this->rolesDeTaller());
    }

    public function esSoloMecanico(): bool
    {
        return Permisos::esSoloMecanico($this->rolesDeTaller());
    }

    /**
     * @return BelongsTo<Trabajador, $this>
     */
    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }
}
