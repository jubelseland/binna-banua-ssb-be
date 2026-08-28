<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->name();
        $joinDate = fake()->dateTimeBetween('-5 years', 'now');

        return [
            'tenant_id' => Tenant::factory(),
            'user_id' => null,
            'employee_number' => fake()->unique()->bothify('EMP-####'),
            'name' => $name,
            'full_name' => $name,
            'email' => fake()->unique()->safeEmail(),
            'employee_type' => fake()->randomElement(['staff', 'coach', 'finance', 'admin']),
            'phone' => fake()->numerify('08##########'),
            'address' => fake()->address(),
            'date_of_birth' => fake()->dateTimeBetween('-55 years', '-20 years'),
            'hire_date' => $joinDate,
            'join_date' => $joinDate,
            'employment_type' => 'full_time',
            'employment_status' => 'active',
            'job_title' => 'Staff SSB',
            'is_active' => true,
        ];
    }
}
