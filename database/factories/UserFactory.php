<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
            'remember_token' => Str::random(10),
            'role' => UserRole::Admin,
            'is_active' => true,
        ];
    }

    public function unverified(): Factory
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    public function inactive(): Factory
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    public function pelatih(): Factory
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Pelatih,
        ]);
    }

    public function siswa(): Factory
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Siswa,
        ]);
    }

    public function withoutTenant(): Factory
    {
        return $this->state(fn (array $attributes): array => [
            'tenant_id' => null,
        ]);
    }
}
