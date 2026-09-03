<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\TrainingPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainingPeriod> */
class TrainingPeriodFactory extends Factory
{
    protected $model = TrainingPeriod::class;

    public function definition(): array
    {
        $start = now()->startOfYear();

        return ['tenant_id' => Tenant::factory(), 'name' => 'Training Period ' . fake()->year(), 'start_date' => $start->toDateString(), 'end_date' => $start->copy()->endOfYear()->toDateString(), 'reference_year' => $start->year, 'is_active' => false];
    }

    public function active(): static
    {
        return $this->state(['is_active' => true]);
    }
}
