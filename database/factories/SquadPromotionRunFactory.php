<?php

namespace Database\Factories;

use App\Models\SquadPromotionRun;
use App\Models\TrainingPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SquadPromotionRun>
 */
class SquadPromotionRunFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes): string => (string) TrainingPeriod::withoutGlobalScopes()
                ->findOrFail($attributes['training_period_id'])
                ->tenant_id,
            'training_period_id' => TrainingPeriod::factory(),
            'executed_by' => null,
            'idempotency_key' => fake()->unique()->uuid(),
            'effective_date' => now()->toDateString(),
            'promoted_count' => 0,
            'summary' => [],
        ];
    }
}
