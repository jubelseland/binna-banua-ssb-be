<?php

namespace Database\Factories;

use App\Models\PlayerRegistration;
use App\Models\Student;
use App\Models\StudentActivationToken;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StudentActivationToken>
 */
class StudentActivationTokenFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'player_registration_id' => PlayerRegistration::factory(),
            'student_id' => Student::factory(),
            'user_id' => User::factory(),
            'token_hash' => hash('sha256', Str::random(64)),
            'expires_at' => now()->addDays(7),
            'used_at' => null,
        ];
    }
}
