<?php

namespace Database\Factories;

use App\Models\CoachProfile;
use App\Models\Squad;
use App\Models\TrainingScheduleTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingScheduleTemplate>
 */
class TrainingScheduleTemplateFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes): string => (string) Squad::withoutGlobalScopes()
                ->findOrFail($attributes['squad_id'])
                ->tenant_id,
            'squad_id' => Squad::factory(),
            'training_period_id' => fn (array $attributes): string => (string) Squad::withoutGlobalScopes()
                ->findOrFail($attributes['squad_id'])
                ->training_period_id,
            'coach_profile_id' => fn (array $attributes): CoachProfile => CoachProfile::factory()->create([
                'tenant_id' => Squad::withoutGlobalScopes()->findOrFail($attributes['squad_id'])->tenant_id,
            ]),
            'day_of_week' => 1,
            'start_time' => '16:00:00',
            'end_time' => '18:00:00',
            'location' => 'Lapangan Utama',
            'starts_on' => now()->startOfYear()->toDateString(),
            'ends_on' => now()->endOfYear()->toDateString(),
            'is_active' => true,
        ];
    }
}
