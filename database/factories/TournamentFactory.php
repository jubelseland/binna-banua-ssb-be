<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tournament>
 */
class TournamentFactory extends Factory
{
    protected $model = Tournament::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'parent_tournament_id' => null,
            'name' => fake()->sentence(3),
            'location' => fake()->optional()->city(),
            'age_category' => fake()->optional()->randomElement(['U-10', 'U-12', 'U-14']),
            'start_date' => fake()->dateTimeBetween('now', '+6 months'),
            'end_date' => null,
            'description' => fake()->optional()->sentence(),
            'external_source' => null,
            'status' => 'upcoming',
        ];
    }
}
