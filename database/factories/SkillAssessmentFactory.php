<?php

namespace Database\Factories;

use App\Models\Coach;
use App\Models\SkillAssessment;
use App\Models\Student;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SkillAssessment>
 */
class SkillAssessmentFactory extends Factory
{
    protected $model = SkillAssessment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'student_id' => Student::factory(),
            'coach_id' => Coach::factory(),
            'assessment_date' => fake()->dateTimeBetween('-3 months', 'now'),
            'category' => fake()->randomElement(['teknik', 'fisik', 'taktik', 'mental']),
            'score' => fake()->numberBetween(1, 100),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
