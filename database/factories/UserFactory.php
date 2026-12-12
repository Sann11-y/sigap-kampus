<?php

namespace Database\Factories;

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
            'identity_number' => fake()->unique()->numerify('2201#####'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('Sigap2026!'),
            'role' => User::ROLE_PELAPOR,
            'reporter_type' => User::REPORTER_MAHASISWA,
            'phone_number' => '08'.fake()->numerify('##########'),
            'avatar_path' => null,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function pelaporMahasiswa(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => User::ROLE_PELAPOR,
            'reporter_type' => User::REPORTER_MAHASISWA,
        ]);
    }

    public function pelaporDosen(): static
    {
        return $this->state(fn (array $attributes): array => [
            'identity_number' => fake()->unique()->numerify('04########'),
            'role' => User::ROLE_PELAPOR,
            'reporter_type' => User::REPORTER_DOSEN,
        ]);
    }

    public function petugas(): static
    {
        return $this->state(fn (array $attributes): array => [
            'identity_number' => 'NIP-'.fake()->unique()->numerify('199#########'),
            'role' => User::ROLE_PETUGAS,
            'reporter_type' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'identity_number' => 'NIP-'.fake()->unique()->numerify('198#########'),
            'role' => User::ROLE_ADMIN,
            'reporter_type' => null,
        ]);
    }

    public function superadmin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'identity_number' => 'NIP-'.fake()->unique()->numerify('197#########'),
            'role' => User::ROLE_SUPERADMIN,
            'reporter_type' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
