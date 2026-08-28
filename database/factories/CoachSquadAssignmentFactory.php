<?php

namespace Database\Factories;

use App\Models\CoachProfile;
use App\Models\CoachSquadAssignment;
use App\Models\Employee;
use App\Models\Squad;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoachSquadAssignment>
 */
class CoachSquadAssignmentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes): string => (string) Squad::withoutGlobalScopes()
                ->findOrFail($attributes['squad_id'])
                ->tenant_id,
            'squad_id' => Squad::factory(),
            'coach_profile_id' => function (array $attributes): CoachProfile {
                $tenantId = Squad::withoutGlobalScopes()->findOrFail($attributes['squad_id'])->tenant_id;

                return CoachProfile::factory()->create([
                    'tenant_id' => $tenantId,
                    'employee_id' => Employee::factory()->create([
                        'tenant_id' => $tenantId,
                        'employee_type' => 'coach',
                    ])->id,
                ]);
            },
            'assignment_type' => CoachSquadAssignment::TYPE_HEAD,
            'starts_at' => now()->subMonth()->toDateString(),
            'ends_at' => null,
        ];
    }

    public function assistant(): static
    {
        return $this->state(['assignment_type' => CoachSquadAssignment::TYPE_ASSISTANT]);
    }
}
