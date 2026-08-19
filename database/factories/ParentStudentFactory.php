<?php

namespace Database\Factories;

use App\Models\ParentStudent;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ParentStudent>
 */
class ParentStudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'student_id' => Student::factory(),
            'relation' => fake()->randomElement(['ayah', 'ibu', 'wali']),
            'is_primary_contact' => true,
        ];
    }
}
