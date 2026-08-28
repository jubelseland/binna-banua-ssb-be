<?php

namespace Database\Factories;

use App\Models\AgeGroup;
use App\Models\Squad;
use App\Models\TrainingPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Squad>
 */
class SquadFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes): string => (string) AgeGroup::withoutGlobalScopes()
                ->findOrFail($attributes['age_group_id'])
                ->tenant_id,
            'age_group_id' => AgeGroup::factory(),
            'training_period_id' => fn (array $attributes): TrainingPeriod => TrainingPeriod::factory()->create([
                'tenant_id' => AgeGroup::withoutGlobalScopes()->findOrFail($attributes['age_group_id'])->tenant_id,
            ]),
            'name' => fake()->unique()->bothify('Squad ?#'),
            'capacity' => 20,
            'status' => 'active',
        ];
    }
}
