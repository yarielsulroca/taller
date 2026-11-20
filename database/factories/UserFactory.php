<?php

namespace Database\Factories;

use App\Domain\Roles\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'roles' => [Rol::Admin->value],
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function withRoles(Rol ...$roles): static
    {
        return $this->state(fn (array $attributes) => [
            'roles' => array_map(fn (Rol $rol) => $rol->value, $roles),
        ]);
    }

    public function mecanico(): static
    {
        return $this->withRoles(Rol::Mecanico);
    }

    public function recepcion(): static
    {
        return $this->withRoles(Rol::Recepcion);
    }

    public function administracion(): static
    {
        return $this->withRoles(Rol::Administracion);
    }

    public function jefeTaller(): static
    {
        return $this->withRoles(Rol::JefeTaller);
    }
}
