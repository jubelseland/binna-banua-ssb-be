<?php

use App\Models\AttendanceSetting;
use App\Models\CoachSquadAssignment;
use App\Models\Role;
use App\Models\Squad;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->seed();
});

test('public registration creates a pending student without an account', function (): void {
    $response = $this->postJson('/api/v1/public/students/register', [
        'name' => 'Landing Student',
        'birth_date' => '2016-08-01',
        'gender' => 'male',
        'address' => 'SSB address',
    ]);

    $response->assertCreated();

    expect(Student::query()->where('name', 'Landing Student')->firstOrFail()->only(['user_id', 'registration_status', 'player_status']))
        ->toBe(['user_id' => null, 'registration_status' => 'submitted', 'player_status' => 'pending']);
});

test('active actor must belong to the authenticated user', function (): void {
    $tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $student = User::factory()->asStudent()->create(['tenant_id' => $tenant->id]);
    $role = Role::query()->where('tenant_id', $tenant->id)->where('code', 'siswa')->firstOrFail();
    expect($student->roles()->whereKey($role->id)->exists())->toBeTrue();

    $this->withToken($student->createToken('phase-9b')->plainTextToken)
        ->getJson('/api/v1/auth/me?active_actor=coach')
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'INVALID_ACTOR_CONTEXT');

    $this->withToken($student->createToken('phase-9b')->plainTextToken)
        ->getJson('/api/v1/auth/me?active_actor=student')
        ->assertOk()
        ->assertJsonPath('data.active_actor', 'student');
});

test('coach opens a session qr and student scans it once', function (): void {
    $tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    AttendanceSetting::factory()->create(['tenant_id' => $tenant->id, 'require_selfie' => false]);
    $coach = User::factory()->asCoach()->create(['tenant_id' => $tenant->id]);
    $student = User::factory()->asStudent()->create(['tenant_id' => $tenant->id]);
    $squad = Squad::factory()->create(['tenant_id' => $tenant->id]);
    CoachSquadAssignment::factory()->create(['tenant_id' => $tenant->id, 'coach_profile_id' => $coach->coachProfile->id, 'squad_id' => $squad->id]);
    $session = TrainingSession::factory()->create(['tenant_id' => $tenant->id, 'squad_id' => $squad->id, 'training_period_id' => null, 'coach_profile_id' => $coach->coachProfile->id]);
    $squad->memberships()->create(['tenant_id' => $tenant->id, 'student_id' => $student->student->id, 'starts_at' => now()->toDateString(), 'status' => 'active', 'source' => 'manual']);
    $coachToken = $coach->createToken('phase-9b')->plainTextToken;
    $studentToken = $student->createToken('phase-9b')->plainTextToken;

    $this->app['auth']->forgetGuards();
    $this->withToken($coachToken)->postJson('/api/v1/pwa/coach/sessions/' . $session->id . '/check-in', ['latitude' => -6.2, 'longitude' => 106.8])->assertOk();
    $this->app['auth']->forgetGuards();
    $this->withToken($coachToken)->postJson('/api/v1/pwa/coach/sessions/' . $session->id . '/attendance/open')->assertOk();
    $this->app['auth']->forgetGuards();
    $qr = $this->withToken($coachToken)->getJson('/api/v1/pwa/coach/sessions/' . $session->id . '/attendance/qr')->assertOk()->json('data.qr_token');
    $this->app['auth']->forgetGuards();
    $this->withToken($studentToken)->postJson('/api/v1/pwa/student/attendance/scan', ['qr_token' => $qr])->assertCreated();
    $this->app['auth']->forgetGuards();
    $this->withToken($studentToken)->postJson('/api/v1/pwa/student/attendance/scan', ['qr_token' => $qr])->assertStatus(409);
    $this->app['auth']->forgetGuards();
    $expiredQr = $this->withToken($coachToken)->getJson('/api/v1/pwa/coach/sessions/' . $session->id . '/attendance/qr')->assertOk()->json('data.qr_token');
    Carbon::setTestNow(now()->addSeconds(61));
    $this->app['auth']->forgetGuards();
    $this->withToken($studentToken)->postJson('/api/v1/pwa/student/attendance/scan', ['qr_token' => $expiredQr])->assertStatus(422)->assertJsonPath('error_code', 'QR_TOKEN_EXPIRED');
    Carbon::setTestNow();
});
