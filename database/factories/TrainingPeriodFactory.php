<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\TrainingPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingPeriod>
 */
class TrainingPeriodFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $year = fake()->numberBetween(2024, 2030);

        return [
            'tenant_id' => Tenant::factory(),
            'name' => "Periode {$year}",
            'start_date' => "{$year}-01-01",
            'end_date' => "{$year}-12-31",
            'is_active' => false,
        ];
    }

    public function active(): static
    {
        return $this->state(['is_active' => true]);
    }
}
