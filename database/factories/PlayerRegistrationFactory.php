<?php

namespace Database\Factories;

use App\Models\PlayerRegistration;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PlayerRegistration>
 */
class PlayerRegistrationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $birthYear = fake()->numberBetween(2008, 2018);

        return [
            'tenant_id' => Tenant::factory(),
            'age_group_id' => null,
            'student_id' => null,
            'registration_number' => 'PPDB-' . now()->year . '-' . fake()->unique()->numerify('######'),
            'status' => PlayerRegistration::STATUS_SUBMITTED,
            'player_name' => fake()->name(),
            'birth_year' => $birthYear,
            'gender' => fake()->randomElement(['L', 'P']),
            'address' => fake()->address(),
            'medical_notes' => null,
            'guardian_name' => fake()->name(),
            'guardian_relation' => 'ibu',
            'guardian_phone' => fake()->numerify('08##########'),
            'guardian_email' => fake()->safeEmail(),
            'notes' => null,
            'status_token_hash' => hash('sha256', Str::random(64)),
            'consented_at' => now(),
            'submitted_at' => now(),
            'reviewed_at' => null,
        ];
    }
}
