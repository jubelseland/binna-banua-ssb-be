<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Coach;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'batch_id' => Batch::factory(),
            'coach_id' => null,
            'session_date' => fake()->date(),
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'location' => fake()->optional()->city(),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function withCoach(): static
    {
        return $this->state(fn (array $attributes): array => [
            'coach_id' => Coach::factory(),
        ]);
    }
}
