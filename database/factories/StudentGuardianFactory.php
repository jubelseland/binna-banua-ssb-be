<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudentGuardian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentGuardian>
 */
class StudentGuardianFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes): string => (string) Student::withoutGlobalScopes()
                ->findOrFail($attributes['student_id'])
                ->tenant_id,
            'student_id' => Student::factory(),
            'name' => fake()->name(),
            'relation' => fake()->randomElement(['ayah', 'ibu', 'wali', 'lainnya']),
            'phone' => fake()->numerify('08##########'),
            'email' => fake()->safeEmail(),
            'is_primary_contact' => false,
            'is_emergency_contact' => false,
            'notes' => null,
        ];
    }
}
