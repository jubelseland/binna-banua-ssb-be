<?php

namespace Database\Factories;

use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentSquadMembership>
 */
class StudentSquadMembershipFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes): string => (string) Squad::withoutGlobalScopes()
                ->findOrFail($attributes['squad_id'])
                ->tenant_id,
            'squad_id' => Squad::factory(),
            'student_id' => fn (array $attributes): Student => Student::factory()->create([
                'tenant_id' => Squad::withoutGlobalScopes()->findOrFail($attributes['squad_id'])->tenant_id,
            ]),
            'starts_at' => now()->subMonths(3)->toDateString(),
            'ends_at' => null,
            'status' => StudentSquadMembership::STATUS_ACTIVE,
            'notes' => null,
        ];
    }

    public function ended(): static
    {
        return $this->state([
            'ends_at' => now()->subDay()->toDateString(),
            'status' => StudentSquadMembership::STATUS_ENDED,
        ]);
    }
}
