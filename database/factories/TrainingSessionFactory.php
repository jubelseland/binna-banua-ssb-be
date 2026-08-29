<?php

namespace Database\Factories;

use App\Models\Squad;
use App\Models\TrainingScheduleTemplate;
use App\Models\TrainingSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingSession>
 */
class TrainingSessionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes): string => (string) Squad::withoutGlobalScopes()
                ->findOrFail($attributes['squad_id'])
                ->tenant_id,
            'squad_id' => Squad::factory(),
            'schedule_template_id' => null,
            'coach_profile_id' => null,
            'session_date' => now()->toDateString(),
            'start_time' => '16:00:00',
            'end_time' => '18:00:00',
            'location' => 'Lapangan Utama',
            'status' => TrainingSession::STATUS_SCHEDULED,
        ];
    }

    public function fromTemplate(TrainingScheduleTemplate $template, string $date): static
    {
        return $this->state(fn (): array => [
            'tenant_id' => $template->tenant_id,
            'schedule_template_id' => $template->id,
            'squad_id' => $template->squad_id,
            'coach_profile_id' => $template->coach_profile_id,
            'session_date' => $date,
            'start_time' => $template->start_time,
            'end_time' => $template->end_time,
            'location' => $template->location,
        ]);
    }
}
