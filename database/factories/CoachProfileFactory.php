<?php

namespace Database\Factories;

use App\Models\CoachProfile;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoachProfile>
 */
class CoachProfileFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes): string => (string) Employee::withoutGlobalScopes()
                ->findOrFail($attributes['employee_id'])
                ->tenant_id,
            'employee_id' => Employee::factory()->state(['employee_type' => 'coach']),
            'specialization' => fake()->randomElement(['Teknik dasar', 'Kiper', 'Fisik']),
            'license_number' => fake()->unique()->bothify('LIC-####'),
            'coaching_notes' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}
