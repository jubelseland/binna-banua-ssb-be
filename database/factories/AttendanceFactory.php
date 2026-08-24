<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'schedule_id' => Schedule::factory(),
            'student_id' => Student::factory(),
            'status' => fake()->randomElement(['hadir', 'izin', 'sakit', 'alpa']),
            'note' => fake()->optional()->sentence(),
            'recorded_by' => User::factory()->pelatih(),
            'recorded_at' => now(),
        ];
    }
}
