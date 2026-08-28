<?php

use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Coach;
use App\Models\DeviceSession;
use App\Models\Schedule;
use App\Models\SkillAssessment;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\Tournament;
use App\Models\TournamentParticipant;
use App\Models\TournamentResult;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

it('returns stable role profiles, permissions, menu, and current device from auth me', function (): void {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->siswa()->create([
        'tenant_id' => $tenant->id,
        'email' => 'mod03-siswa@example.test',
    ]);
    assignIdentityRole($user, 'siswa');
    Student::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $user->id,
        'name' => 'Siswa MOD-03',
    ]);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => 'mod03-siswa@example.test',
        'password' => 'password',
        'device_name' => 'MOD-03 Test Device',
        'platform' => 'android',
    ]);

    $login->assertSuccessful()
        ->assertJsonPath('data.profiles.student.name', 'Siswa MOD-03')
        ->assertJsonPath('data.device_session.is_current', true)
        ->assertJsonPath('data.menu.0.key', 'dashboard');

    $this->withToken($login->json('data.token'))
        ->getJson('/api/v1/auth/me')
        ->assertSuccessful()
        ->assertJsonPath('data.profiles.student.name', 'Siswa MOD-03')
        ->assertJsonPath('data.profiles.employee', null)
        ->assertJsonPath('data.profiles.coach', null)
        ->assertJsonPath('data.device_session.is_current', true)
        ->assertJsonFragment(['key' => 'student.profile', 'permission' => 'student.profile.view']);
});

it('returns and clears the authenticated user notification unread count', function (): void {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->siswa()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($user, 'siswa');

    $user->notifications()->createMany([
        ['id' => (string) Str::uuid(), 'type' => 'test', 'data' => ['title' => 'Unread 1'], 'read_at' => null],
        ['id' => (string) Str::uuid(), 'type' => 'test', 'data' => ['title' => 'Unread 2'], 'read_at' => null],
        ['id' => (string) Str::uuid(), 'type' => 'test', 'data' => ['title' => 'Read'], 'read_at' => now()],
    ]);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/notifications/unread-count')
        ->assertSuccessful()
        ->assertJsonPath('data.unread_count', 2);

    $this->postJson('/api/v1/notifications/mark-all-read')
        ->assertSuccessful()
        ->assertJsonPath('data.updated_count', 2);

    $this->getJson('/api/v1/notifications/unread-count')
        ->assertSuccessful()
        ->assertJsonPath('data.unread_count', 0);
});

it('rejects inactive users from authenticated api endpoints', function (): void {
    $user = User::factory()->siswa()->inactive()->create();
    assignIdentityRole($user, 'siswa');

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/auth/me')
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_ROLE');
});

it('returns the aggregated student dashboard summary', function (): void {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->siswa()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($user, 'siswa');
    $student = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $user->id,
        'status' => 'active',
    ]);
    $batch = Batch::factory()->create(['tenant_id' => $tenant->id]);
    $schedule = Schedule::factory()->create(['batch_id' => $batch->id]);
    $recorder = User::factory()->pelatih()->create(['tenant_id' => $tenant->id]);
    Attendance::factory()->create([
        'schedule_id' => $schedule->id,
        'student_id' => $student->id,
        'recorded_by' => $recorder->id,
        'status' => 'hadir',
    ]);
    Attendance::factory()->create([
        'schedule_id' => Schedule::factory()->create(['batch_id' => $batch->id])->id,
        'student_id' => $student->id,
        'recorded_by' => $recorder->id,
        'status' => 'izin',
    ]);
    $coach = Coach::factory()->create(['tenant_id' => $tenant->id]);
    SkillAssessment::factory()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
        'coach_id' => $coach->id,
        'score' => 80,
    ]);
    $tournament = Tournament::factory()->create(['tenant_id' => $tenant->id]);
    TournamentParticipant::factory()->create([
        'tournament_id' => $tournament->id,
        'student_id' => $student->id,
    ]);
    TournamentResult::factory()->create([
        'tournament_id' => $tournament->id,
        'student_id' => $student->id,
        'result' => 'menang',
    ]);
    DeviceSession::factory()->create(['user_id' => $user->id]);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/student/dashboard')
        ->assertSuccessful()
        ->assertJsonPath('data.summary.student_id', (string) $student->id)
        ->assertJsonPath('data.summary.attendance.total', 2)
        ->assertJsonPath('data.summary.attendance.hadir', 1)
        ->assertJsonPath('data.summary.attendance.attendance_rate', 50)
        ->assertJsonPath('data.summary.assessments.total', 1)
        ->assertJsonPath('data.summary.assessments.average_score', 80)
        ->assertJsonPath('data.summary.tournaments.participations_count', 1)
        ->assertJsonPath('data.summary.tournaments.wins_count', 1)
        ->assertJsonPath('data.summary.notifications.unread_count', 0)
        ->assertJsonPath('data.summary.devices.active_count', 1);
});
