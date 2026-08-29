<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudentAttendanceEntry;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentAttendanceEntry>
 */
class StudentAttendanceEntryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes): string => (string) TrainingSession::withoutGlobalScopes()
                ->findOrFail($attributes['training_session_id'])
                ->tenant_id,
            'training_session_id' => TrainingSession::factory(),
            'student_id' => fn (array $attributes): Student => Student::factory()->create([
                'tenant_id' => TrainingSession::withoutGlobalScopes()->findOrFail($attributes['training_session_id'])->tenant_id,
            ]),
            'status' => StudentAttendanceEntry::STATUS_HADIR,
            'source' => StudentAttendanceEntry::SOURCE_MANUAL,
            'checked_at' => now(),
            'recorded_by' => User::factory(),
            'notes' => null,
        ];
    }
}
