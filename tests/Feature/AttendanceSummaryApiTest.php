<?php

use App\Models\CoachAttendanceEntry;
use App\Models\Employee;
use App\Models\EmployeeAttendanceEntry;
use App\Models\EmployeeLeaveRequest;
use App\Models\Role;
use App\Models\Squad;
use App\Models\StudentAttendanceEntry;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\TournamentRoster;
use App\Models\TournamentTeam;
use App\Models\TrainingSession;
use App\Models\User;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
});

test('student attendance summary counts expected sessions and missing attendance', function (): void {
    $studentUser = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $student = $studentUser->student;
    $squad = Squad::factory()->create(['tenant_id' => $this->tenant->id]);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'squad_id' => $squad->id,
        'starts_at' => '2026-09-01',
    ]);
    $sessions = TrainingSession::factory()->count(2)->create([
        'tenant_id' => $this->tenant->id,
        'squad_id' => $squad->id,
        'session_date' => '2026-09-10',
        'status' => TrainingSession::STATUS_COMPLETED,
    ]);
    StudentAttendanceEntry::factory()->create([
        'tenant_id' => $this->tenant->id,
        'training_session_id' => $sessions->first()->id,
        'student_id' => $student->id,
        'recorded_by' => $studentUser->id,
        'status' => 'hadir',
    ]);

    $this->withToken($studentUser->createToken('attendance-summary')->plainTextToken)
        ->getJson('/api/v1/pwa/student/attendance/summary?from=2026-09-01&until=2026-09-11')
        ->assertOk()
        ->assertJsonPath('data.total', 2)
        ->assertJsonPath('data.attended', 1)
        ->assertJsonPath('data.absent', 1)
        ->assertJsonPath('data.percentage', 50);
});

test('student attendance summary counts tournament sessions', function (): void {
    $studentUser = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);
    $student = $studentUser->student;
    $team = TournamentTeam::factory()->create(['tenant_id' => $this->tenant->id]);
    TournamentRoster::factory()->create([
        'tenant_id' => $this->tenant->id,
        'tournament_team_id' => $team->id,
        'student_id' => $student->id,
        'assigned_by' => $studentUser->id,
    ]);
    TrainingSession::factory()->forTournamentTeam()->create([
        'tenant_id' => $this->tenant->id,
        'tournament_team_id' => $team->id,
        'session_date' => '2026-09-10',
        'status' => TrainingSession::STATUS_COMPLETED,
    ]);

    $this->withToken($studentUser->createToken('attendance-summary')->plainTextToken)
        ->getJson('/api/v1/pwa/student/attendance/summary?from=2026-09-01&until=2026-09-11')
        ->assertOk()
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.absent', 1);
});

test('coach attendance summary counts assigned sessions and missing check-in as absent', function (): void {
    $coachUser = User::factory()->asCoach()->create(['tenant_id' => $this->tenant->id]);
    $coach = $coachUser->coachProfile;
    $sessions = TrainingSession::factory()->count(2)->create([
        'tenant_id' => $this->tenant->id,
        'coach_profile_id' => $coach->id,
        'session_date' => '2026-09-10',
        'status' => TrainingSession::STATUS_COMPLETED,
    ]);
    CoachAttendanceEntry::factory()->create([
        'tenant_id' => $this->tenant->id,
        'training_session_id' => $sessions->first()->id,
        'coach_profile_id' => $coach->id,
        'status' => 'late',
    ]);

    $this->withToken($coachUser->createToken('attendance-summary')->plainTextToken)
        ->getJson('/api/v1/pwa/coach/attendance/summary?from=2026-09-01&until=2026-09-11')
        ->assertOk()
        ->assertJsonPath('data.total', 2)
        ->assertJsonPath('data.late', 1)
        ->assertJsonPath('data.absent', 1)
        ->assertJsonPath('data.percentage', 50);
});

test('employee and custom role attendance summary uses weekdays and approved leave', function (): void {
    $user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'user_id' => $user->id,
        'join_date' => '2026-09-01',
    ]);
    $role = Role::factory()->create(['tenant_id' => $this->tenant->id, 'is_system' => false]);
    $user->roles()->attach($role->id);

    foreach ([
        ['date' => '2026-09-07', 'status' => 'present'],
        ['date' => '2026-09-08', 'status' => 'late'],
        ['date' => '2026-09-09', 'status' => 'present'],
    ] as $attendance) {
        EmployeeAttendanceEntry::factory()->create([
            'tenant_id' => $this->tenant->id,
            'employee_id' => $employee->id,
            'attendance_date' => $attendance['date'],
            'status' => $attendance['status'],
        ]);
    }

    EmployeeLeaveRequest::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee->id,
        'start_date' => '2026-09-10',
        'end_date' => '2026-09-10',
        'status' => 'approved',
    ]);

    $this->withToken($user->createToken('attendance-summary')->plainTextToken)
        ->withHeader('X-Active-Actor', 'employee')
        ->getJson('/api/v1/pwa/employee/attendance/summary?from=2026-09-07&until=2026-09-11')
        ->assertOk()
        ->assertJsonPath('data.total', 5)
        ->assertJsonPath('data.eligible', 4)
        ->assertJsonPath('data.excused', 1)
        ->assertJsonPath('data.absent', 1)
        ->assertJsonPath('data.attended', 3)
        ->assertJsonPath('data.percentage', 75);
});

test('employee attendance summary excludes Sundays', function (): void {
    $user = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'user_id' => $user->id,
        'join_date' => '2026-09-05',
    ]);
    $role = Role::factory()->create(['tenant_id' => $this->tenant->id, 'is_system' => false]);
    $user->roles()->attach($role->id);

    foreach (['2026-09-05', '2026-09-06', '2026-09-07'] as $date) {
        EmployeeAttendanceEntry::factory()->create([
            'tenant_id' => $this->tenant->id,
            'employee_id' => $employee->id,
            'attendance_date' => $date,
            'status' => 'present',
        ]);
    }

    $this->withToken($user->createToken('attendance-summary')->plainTextToken)
        ->withHeader('X-Active-Actor', 'employee')
        ->getJson('/api/v1/pwa/employee/attendance/summary?from=2026-09-05&until=2026-09-07')
        ->assertOk()
        ->assertJsonPath('data.total', 2)
        ->assertJsonPath('data.attended', 2)
        ->assertJsonPath('data.absent', 0)
        ->assertJsonPath('data.percentage', 100);
});
