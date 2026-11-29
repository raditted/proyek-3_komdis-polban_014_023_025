<?php

namespace Database\Factories;

use App\Enums\RoleUser;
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
            'nim_nip' => fake()->unique()->numerify('251511###'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => RoleUser::PELAPOR,
            'remember_token' => Str::random(10),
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

    public function komdisJurusan(): static
    {
        return $this->state(fn (array $attributes) => [
            'nim_nip' => fake()->unique()->numerify('198704##########'),
            'role' => RoleUser::KOMDIS_JURUSAN,
        ]);
    }

    public function komdisPusat(): static
    {
        return $this->state(fn (array $attributes) => [
            'nim_nip' => fake()->unique()->numerify('198001##########'),
            'role' => RoleUser::KOMDIS_PUSAT,
        ]);
    }

    public function direktur(): static
    {
        return $this->state(fn (array $attributes) => [
            'nim_nip' => fake()->unique()->numerify('197503##########'),
            'role' => RoleUser::DIREKTUR,
        ]);
    }
}
