<?php

namespace Database\Factories;

use App\Models\ScheduleException;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleException>
 */
class ScheduleExceptionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'schedule_template_id' => null,
            'training_session_id' => null,
            'squad_id' => null,
            'coach_profile_id' => null,
            'type' => ScheduleException::TYPE_CANCEL,
            'applies_on' => now()->toDateString(),
            'status' => ScheduleException::STATUS_APPLIED,
        ];
    }
}
