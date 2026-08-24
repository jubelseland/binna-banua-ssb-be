<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Violation>
 */
class ViolationFactory extends Factory
{
    protected $model = Violation::class;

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
            'victim_student_id' => null,
            'category' => 'indisipliner',
            'severity' => fake()->randomElement(['ringan', 'sedang', 'berat']),
            'incident_date' => fake()->date(),
            'description' => fake()->sentence(),
            'action_taken' => null,
            'status' => 'dalam_proses',
            'reported_by' => User::factory()->pelatih(),
            'visibility' => 'private',
        ];
    }
}
