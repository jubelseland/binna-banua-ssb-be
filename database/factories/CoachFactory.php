<?php

namespace Database\Factories;

use App\Models\Coach;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coach>
 */
class CoachFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'user_id' => User::factory()->pelatih(),
            'name' => fake()->name(),
            'specialization' => fake()->optional()->randomElement(['Kiper', 'Teknik dasar', 'Fisik']),
            'phone' => fake()->optional()->numerify('08##########'),
            'join_date' => fake()->optional()->date(),
        ];
    }
}
