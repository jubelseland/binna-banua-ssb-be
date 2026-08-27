<?php

namespace Database\Factories;

use App\Models\DeviceSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DeviceSession>
 */
class DeviceSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'token_id' => (string) Str::uuid(),
            'device_name' => fake()->optional()->randomElement(['Android Samsung', 'iPhone 15', 'Chrome macOS']),
            'platform' => fake()->optional()->randomElement(['android', 'ios', 'web']),
            'last_used_at' => now(),
            'fcm_token' => null,
            'revoked_at' => null,
        ];
    }
}
