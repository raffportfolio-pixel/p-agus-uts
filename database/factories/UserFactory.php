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
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'nim_nip' => (string) fake()->unique()->numerify('230511###'),
            'role' => User::ROLE_MAHASISWA,
            'department' => fake()->randomElement(['Teknik Informatika', 'Sistem Informasi', 'Desain Komunikasi Visual', 'Ilmu Komunikasi']),
            'phone' => fake()->numerify('0812########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * State untuk akun admin / petugas laboratorium.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_ADMIN,
            'nim_nip' => (string) fake()->unique()->numerify('198804122015041###'),
            'department' => 'UPT Laboratorium & Sarana Kampus',
        ]);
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
}
