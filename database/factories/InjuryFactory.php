<?php

namespace Database\Factories;

use App\Models\Injury;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Injury> */
class InjuryFactory extends Factory
{
    protected $model = Injury::class;

    public function definition(): array
    {
        return ['tenant_id' => Tenant::factory(), 'student_id' => Student::factory(), 'training_session_id' => null, 'reported_by' => User::factory(), 'occurred_at' => now(), 'location' => 'Training Field', 'injury_type' => 'Sprain', 'severity' => 'minor', 'initial_treatment' => 'First aid', 'status' => 'reported', 'notes' => null];
    }
}
