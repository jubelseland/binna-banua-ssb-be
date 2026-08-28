<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Student;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'user_id' => null,
            'batch_id' => Batch::factory(),
            'name' => fake()->name(),
            'birthdate' => $birthdate = fake()->date(),
            'birth_year' => (int) substr($birthdate, 0, 4),
            'gender' => fake()->randomElement(['L', 'P']),
            'address' => fake()->optional()->address(),
            'photo_url' => null,
            'join_date' => fake()->date(),
            'status' => 'active',
        ];
    }
}
