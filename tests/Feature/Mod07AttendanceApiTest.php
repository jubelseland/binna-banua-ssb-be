<?php

use App\Models\AgeGroup;
use App\Models\CoachProfile;
use App\Models\Employee;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentAttendanceEntry;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\TrainingPeriod;
use App\Models\TrainingSession;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * @return array{
 *     tenant: Tenant,
 *     squad: Squad,
 *     coachUser: User,
 *     coachProfile: CoachProfile,
 *     staff: User,
 *     session: TrainingSession,
 *     studentUser: User,
 *     student: Student
 * }
 */
function playerAttendanceFixture(): array
{
    $tenant = Tenant::factory()->create();
    TenantSetting::factory()->create(['tenant_id' => $tenant->id, 'timezone' => 'UTC']);
    $period = TrainingPeriod::factory()->active()->create(['tenant_id' => $tenant->id]);
    $ageGroup = AgeGroup::factory()->create(['tenant_id' => $tenant->id]);
    $squad = Squad::factory()->create([
        'tenant_id' => $tenant->id,
        'age_group_id' => $ageGroup->id,
        'training_period_id' => $period->id,
    ]);

    $coachUser = User::factory()->pelatih()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($coachUser, 'pelatih');
    $employee = Employee::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $coachUser->id,
        'employee_type' => 'coach',
    ]);
    $coachProfile = CoachProfile::factory()->create([
        'tenant_id' => $tenant->id,
        'employee_id' => $employee->id,
    ]);

    $staff = User::factory()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($staff, 'admin_staff');

    $studentUser = User::factory()->siswa()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($studentUser, 'siswa');
    $student = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $studentUser->id,
    ]);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
        'squad_id' => $squad->id,
    ]);

    $session = TrainingSession::factory()->create([
        'tenant_id' => $tenant->id,
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'session_date' => now('UTC')->toDateString(),
        'status' => TrainingSession::STATUS_SCHEDULED,
    ]);

    return compact('tenant', 'squad', 'coachUser', 'coachProfile', 'staff', 'session', 'studentUser', 'student');
}

it('lets a coach scan a roster student and returns the same row on a second scan', function (): void {
    ['coachUser' => $coachUser, 'session' => $session, 'student' => $student] = playerAttendanceFixture();
    Sanctum::actingAs($coachUser);

    $first = $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/scan", [
        'student_id' => $student->id,
        'status' => StudentAttendanceEntry::STATUS_HADIR,
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', StudentAttendanceEntry::STATUS_HADIR)
        ->assertJsonPath('data.source', StudentAttendanceEntry::SOURCE_BARCODE);

    $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/scan", [
        'student_id' => $student->id,
        'status' => StudentAttendanceEntry::STATUS_TERLAMBAT,
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.id', $first->json('data.id'))
        ->assertJsonPath('data.status', StudentAttendanceEntry::STATUS_HADIR);

    expect(StudentAttendanceEntry::withoutGlobalScopes()->count())->toBe(1);
});

it('lets a coach record manual statuses including terlambat, izin, sakit, and alpa', function (): void {
    ['tenant' => $tenant, 'squad' => $squad, 'coachUser' => $coachUser, 'session' => $session] = playerAttendanceFixture();
    Sanctum::actingAs($coachUser);

    foreach ([
        StudentAttendanceEntry::STATUS_TERLAMBAT,
        StudentAttendanceEntry::STATUS_IZIN,
        StudentAttendanceEntry::STATUS_SAKIT,
        StudentAttendanceEntry::STATUS_ALPA,
    ] as $status) {
        $other = Student::factory()->create(['tenant_id' => $tenant->id]);
        StudentSquadMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'student_id' => $other->id,
            'squad_id' => $squad->id,
        ]);

        $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/manual", [
            'student_id' => $other->id,
            'status' => $status,
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', $status)
            ->assertJsonPath('data.source', StudentAttendanceEntry::SOURCE_MANUAL);
    }
});

it('rejects a second manual record for the same student and session', function (): void {
    ['coachUser' => $coachUser, 'session' => $session, 'student' => $student] = playerAttendanceFixture();
    Sanctum::actingAs($coachUser);

    $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/manual", [
        'student_id' => $student->id,
        'status' => StudentAttendanceEntry::STATUS_HADIR,
    ])->assertCreated();

    $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/manual", [
        'student_id' => $student->id,
        'status' => StudentAttendanceEntry::STATUS_IZIN,
    ])
        ->assertConflict()
        ->assertJsonPath('error_code', 'ATTENDANCE_ALREADY_RECORDED');
});

it('rejects scan when the student is not on the session roster', function (): void {
    ['tenant' => $tenant, 'coachUser' => $coachUser, 'session' => $session] = playerAttendanceFixture();
    $outsider = Student::factory()->create(['tenant_id' => $tenant->id]);
    Sanctum::actingAs($coachUser);

    $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/scan", [
        'student_id' => $outsider->id,
    ])
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'ATTENDANCE_NOT_ON_ROSTER');
});

it('rejects attendance on a cancelled session', function (): void {
    ['coachUser' => $coachUser, 'session' => $session, 'student' => $student] = playerAttendanceFixture();
    $session->update(['status' => TrainingSession::STATUS_CANCELLED]);
    Sanctum::actingAs($coachUser);

    $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/scan", [
        'student_id' => $student->id,
    ])
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'ATTENDANCE_SESSION_CANCELLED');
});

it('rejects new attendance on a completed session but allows correction', function (): void {
    ['coachUser' => $coachUser, 'session' => $session, 'student' => $student] = playerAttendanceFixture();
    Sanctum::actingAs($coachUser);

    $entryId = $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/manual", [
        'student_id' => $student->id,
        'status' => StudentAttendanceEntry::STATUS_HADIR,
    ])->assertCreated()->json('data.id');

    $session->update(['status' => TrainingSession::STATUS_COMPLETED]);

    $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/scan", [
        'student_id' => $student->id,
    ])
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'ATTENDANCE_SESSION_CLOSED');

    $this->patchJson("/api/v1/coach/attendance/{$entryId}", [
        'status' => StudentAttendanceEntry::STATUS_TERLAMBAT,
        'notes' => 'Salah tap',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.status', StudentAttendanceEntry::STATUS_TERLAMBAT)
        ->assertJsonPath('data.notes', 'Salah tap');
});

it('lists today sessions with roster counts and session roster rows', function (): void {
    ['coachUser' => $coachUser, 'session' => $session, 'student' => $student] = playerAttendanceFixture();
    Sanctum::actingAs($coachUser);

    $this->getJson('/api/v1/coach/training-sessions/today')
        ->assertSuccessful()
        ->assertJsonPath('data.0.id', (string) $session->id)
        ->assertJsonPath('data.0.roster_count', 1)
        ->assertJsonPath('data.0.recorded_count', 0);

    $this->getJson("/api/v1/coach/training-sessions/{$session->id}/roster")
        ->assertSuccessful()
        ->assertJsonPath('data.roster.0.student.id', (string) $student->id)
        ->assertJsonPath('data.roster.0.attendance', null);

    $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/scan", [
        'student_id' => $student->id,
    ])->assertCreated();

    $this->getJson('/api/v1/coach/training-sessions/today')
        ->assertSuccessful()
        ->assertJsonPath('data.0.recorded_count', 1);

    $this->getJson("/api/v1/coach/training-sessions/{$session->id}/roster")
        ->assertSuccessful()
        ->assertJsonPath('data.roster.0.attendance.status', StudentAttendanceEntry::STATUS_HADIR);
});

it('lets a student read only their own summary and history', function (): void {
    [
        'tenant' => $tenant,
        'squad' => $squad,
        'coachUser' => $coachUser,
        'session' => $session,
        'studentUser' => $studentUser,
        'student' => $student,
    ] = playerAttendanceFixture();

    $otherUser = User::factory()->siswa()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($otherUser, 'siswa');
    $other = Student::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $otherUser->id]);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $other->id,
        'squad_id' => $squad->id,
    ]);

    Sanctum::actingAs($coachUser);
    $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/manual", [
        'student_id' => $student->id,
        'status' => StudentAttendanceEntry::STATUS_HADIR,
    ])->assertCreated();
    $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/manual", [
        'student_id' => $other->id,
        'status' => StudentAttendanceEntry::STATUS_ALPA,
    ])->assertCreated();

    Sanctum::actingAs($studentUser);
    $this->getJson('/api/v1/student/attendance/summary?from=' . now('UTC')->toDateString() . '&to=' . now('UTC')->toDateString())
        ->assertSuccessful()
        ->assertJsonPath('data.hadir', 1)
        ->assertJsonPath('data.alpa', 0)
        ->assertJsonPath('data.total', 1);

    $this->getJson('/api/v1/student/attendance/history')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.student_id', (string) $student->id);
});

it('lets staff read summary and export csv for the tenant only', function (): void {
    ['staff' => $staff, 'coachUser' => $coachUser, 'session' => $session, 'student' => $student] = playerAttendanceFixture();
    Sanctum::actingAs($coachUser);
    $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/manual", [
        'student_id' => $student->id,
        'status' => StudentAttendanceEntry::STATUS_HADIR,
    ])->assertCreated();

    Sanctum::actingAs($staff);
    $this->getJson('/api/v1/admin/attendance/summary?from=' . now('UTC')->toDateString() . '&to=' . now('UTC')->toDateString())
        ->assertSuccessful()
        ->assertJsonPath('data.hadir', 1);

    $csv = $this->get('/api/v1/admin/attendance/export?from=' . now('UTC')->toDateString() . '&to=' . now('UTC')->toDateString())
        ->assertSuccessful()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->streamedContent();

    expect($csv)->toContain('Nama siswa');
});

it('hides other tenants and forbids students from recording attendance', function (): void {
    ['session' => $session, 'student' => $student, 'studentUser' => $studentUser] = playerAttendanceFixture();
    $foreign = playerAttendanceFixture();

    Sanctum::actingAs($studentUser);
    $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/scan", [
        'student_id' => $student->id,
    ])->assertForbidden();

    Sanctum::actingAs($foreign['coachUser']);
    $this->postJson("/api/v1/coach/training-sessions/{$session->id}/attendance/scan", [
        'student_id' => $student->id,
    ])->assertNotFound();
});
