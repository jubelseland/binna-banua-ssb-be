<?php

use App\Events\TrainingScheduleChanged;
use App\Models\AgeGroup;
use App\Models\CalendarEvent;
use App\Models\CoachProfile;
use App\Models\Employee;
use App\Models\ScheduleException;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\TrainingPeriod;
use App\Models\TrainingSession;
use App\Models\User;
use App\Notifications\TrainingScheduleChangedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

/**
 * @return array{
 *     tenant: Tenant,
 *     squad: Squad,
 *     coachUser: User,
 *     coachProfile: CoachProfile,
 *     staff: User
 * }
 */
function trainingScheduleFixture(): array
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

    return compact('tenant', 'squad', 'coachUser', 'coachProfile', 'staff');
}

function weekdayCountInWindow(int $dayOfWeek, int $days = 14): int
{
    $count = 0;
    $cursor = CarbonImmutable::now('UTC')->startOfDay();

    for ($i = 0; $i < $days; $i++) {
        if ((int) $cursor->addDays($i)->format('N') === $dayOfWeek) {
            $count++;
        }
    }

    return $count;
}

/**
 * @param  array<string, mixed>  $overrides
 */
function postWeeklyTemplate(Squad $squad, CoachProfile $coachProfile, array $overrides = []): TestResponse
{
    $dayOfWeek = (int) CarbonImmutable::now('UTC')->format('N');

    return test()->postJson('/api/v1/admin/schedule-templates', array_merge([
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'day_of_week' => $dayOfWeek,
        'start_time' => '16:00',
        'end_time' => '18:00',
        'location' => 'Lapangan Utama',
        'starts_on' => now('UTC')->subWeek()->toDateString(),
    ], $overrides));
}

function enrollStudent(Tenant $tenant, Squad $squad): User
{
    $studentUser = User::factory()->siswa()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($studentUser, 'siswa');
    $student = Student::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $studentUser->id]);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
        'squad_id' => $squad->id,
    ]);

    return $studentUser;
}

function firstSquadSession(Squad $squad): TrainingSession
{
    $session = TrainingSession::withoutGlobalScopes()
        ->where('squad_id', $squad->id)
        ->orderBy('session_date')
        ->first();

    expect($session)->not->toBeNull();

    return $session;
}

it('creates a weekly template and generates sessions without duplicating on a second run', function (): void {
    ['staff' => $staff, 'squad' => $squad, 'coachProfile' => $coachProfile] = trainingScheduleFixture();
    $dayOfWeek = (int) CarbonImmutable::now('UTC')->format('N');

    Sanctum::actingAs($staff);

    $this->postJson('/api/v1/admin/schedule-templates', [
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'day_of_week' => $dayOfWeek,
        'start_time' => '16:00',
        'end_time' => '18:00',
        'location' => 'Lapangan Utama',
        'starts_on' => now('UTC')->subWeek()->toDateString(),
        'ends_on' => now('UTC')->addMonths(6)->toDateString(),
    ])->assertCreated();

    $expected = weekdayCountInWindow($dayOfWeek);
    expect(TrainingSession::withoutGlobalScopes()->count())->toBe($expected);

    $this->artisan('training-sessions:generate', ['--days' => 14])->assertSuccessful();
    expect(TrainingSession::withoutGlobalScopes()->count())->toBe($expected);
});

it('skips generating sessions on a tenant holiday that affects training', function (): void {
    ['staff' => $staff, 'squad' => $squad, 'coachProfile' => $coachProfile, 'tenant' => $tenant] = trainingScheduleFixture();
    $today = now('UTC')->toDateString();
    $dayOfWeek = (int) CarbonImmutable::now('UTC')->format('N');

    Sanctum::actingAs($staff);

    $this->postJson('/api/v1/admin/calendar-events', [
        'type' => CalendarEvent::TYPE_HOLIDAY,
        'title' => 'Libur Nasional',
        'starts_on' => $today,
        'ends_on' => $today,
        'affects_training' => true,
    ])->assertCreated();

    $this->postJson('/api/v1/admin/schedule-templates', [
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'day_of_week' => $dayOfWeek,
        'start_time' => '16:00',
        'end_time' => '18:00',
        'starts_on' => now('UTC')->subWeek()->toDateString(),
    ])->assertCreated();

    expect(
        TrainingSession::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereDate('session_date', $today)
            ->count()
    )->toBe(0);
});

it('lets a student read only their squad sessions and hides other tenants', function (): void {
    ['tenant' => $tenant, 'squad' => $squad, 'coachProfile' => $coachProfile, 'staff' => $staff] = trainingScheduleFixture();
    $dayOfWeek = (int) CarbonImmutable::now('UTC')->format('N');
    Sanctum::actingAs($staff);
    $this->postJson('/api/v1/admin/schedule-templates', [
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'day_of_week' => $dayOfWeek,
        'start_time' => '16:00',
        'end_time' => '18:00',
        'starts_on' => now('UTC')->subWeek()->toDateString(),
    ])->assertCreated();

    $studentUser = User::factory()->siswa()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($studentUser, 'siswa');
    $student = Student::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $studentUser->id]);
    StudentSquadMembership::factory()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
        'squad_id' => $squad->id,
    ]);

    $other = trainingScheduleFixture();
    Sanctum::actingAs($other['staff']);
    $this->postJson('/api/v1/admin/schedule-templates', [
        'squad_id' => $other['squad']->id,
        'coach_profile_id' => $other['coachProfile']->id,
        'day_of_week' => $dayOfWeek,
        'start_time' => '09:00',
        'end_time' => '10:00',
        'starts_on' => now('UTC')->subWeek()->toDateString(),
    ])->assertCreated();

    Sanctum::actingAs($studentUser);
    $this->getJson('/api/v1/student/schedules/week')
        ->assertSuccessful()
        ->assertJsonPath('data.sessions.0.squad_id', (string) $squad->id);

    $foreignSession = TrainingSession::withoutGlobalScopes()
        ->where('squad_id', $other['squad']->id)
        ->first();

    $this->getJson("/api/v1/training-sessions/{$foreignSession->id}")
        ->assertNotFound();
});

it('lets a coach read their assigned sessions', function (): void {
    ['coachUser' => $coachUser, 'squad' => $squad, 'coachProfile' => $coachProfile, 'staff' => $staff] = trainingScheduleFixture();
    $dayOfWeek = (int) CarbonImmutable::now('UTC')->format('N');
    Sanctum::actingAs($staff);
    $this->postJson('/api/v1/admin/schedule-templates', [
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'day_of_week' => $dayOfWeek,
        'start_time' => '16:00',
        'end_time' => '18:00',
        'starts_on' => now('UTC')->subWeek()->toDateString(),
    ])->assertCreated();

    Sanctum::actingAs($coachUser);
    $this->getJson('/api/v1/coach/schedules/today')
        ->assertSuccessful()
        ->assertJsonPath('data.sessions.0.coach_profile_id', (string) $coachProfile->id);
});

it('applies extra, cancel, reschedule, relocate, and substitute-coach exceptions', function (): void {
    ['staff' => $staff, 'squad' => $squad, 'coachProfile' => $coachProfile, 'tenant' => $tenant] = trainingScheduleFixture();
    $dayOfWeek = (int) CarbonImmutable::now('UTC')->format('N');
    Sanctum::actingAs($staff);

    $this->postJson('/api/v1/admin/schedule-templates', [
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'day_of_week' => $dayOfWeek,
        'start_time' => '16:00',
        'end_time' => '18:00',
        'starts_on' => now('UTC')->subWeek()->toDateString(),
        'location' => 'Lapangan Utama',
    ])->assertCreated();

    $session = TrainingSession::withoutGlobalScopes()->where('squad_id', $squad->id)->orderBy('session_date')->first();

    $this->postJson('/api/v1/admin/schedule-exceptions', [
        'type' => ScheduleException::TYPE_RESCHEDULE,
        'training_session_id' => $session->id,
        'applies_on' => $session->session_date->toDateString(),
        'start_time' => '17:00',
        'end_time' => '19:00',
    ])->assertCreated();

    expect($session->refresh()->start_time)->toStartWith('17:00');

    $this->postJson('/api/v1/admin/schedule-exceptions', [
        'type' => ScheduleException::TYPE_RELOCATE,
        'training_session_id' => $session->id,
        'applies_on' => $session->session_date->toDateString(),
        'location' => 'Lapangan Cadangan',
    ])->assertCreated();

    expect($session->refresh()->location)->toBe('Lapangan Cadangan');

    $replacement = CoachProfile::factory()->create([
        'tenant_id' => $tenant->id,
        'employee_id' => Employee::factory()->create(['tenant_id' => $tenant->id, 'employee_type' => 'coach'])->id,
    ]);

    $this->postJson('/api/v1/admin/schedule-exceptions', [
        'type' => ScheduleException::TYPE_SUBSTITUTE_COACH,
        'training_session_id' => $session->id,
        'applies_on' => $session->session_date->toDateString(),
        'coach_profile_id' => $replacement->id,
    ])->assertCreated();

    expect((string) $session->refresh()->coach_profile_id)->toBe((string) $replacement->id);

    $this->postJson('/api/v1/admin/schedule-exceptions', [
        'type' => ScheduleException::TYPE_CANCEL,
        'training_session_id' => $session->id,
        'applies_on' => $session->session_date->toDateString(),
        'notes' => 'Hujan',
    ])->assertCreated();

    expect($session->refresh()->status)->toBe(TrainingSession::STATUS_CANCELLED);

    $this->postJson('/api/v1/admin/schedule-exceptions', [
        'type' => ScheduleException::TYPE_EXTRA_SESSION,
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'applies_on' => now('UTC')->addDay()->toDateString(),
        'start_time' => '07:00',
        'end_time' => '08:00',
        'location' => 'Futsal Indoor',
    ])
        ->assertCreated()
        ->assertJsonPath('data.type', ScheduleException::TYPE_EXTRA_SESSION);
});

it('rejects overlapping squad sessions', function (): void {
    ['staff' => $staff, 'squad' => $squad, 'coachProfile' => $coachProfile] = trainingScheduleFixture();
    $dayOfWeek = (int) CarbonImmutable::now('UTC')->format('N');
    Sanctum::actingAs($staff);

    $this->postJson('/api/v1/admin/schedule-templates', [
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'day_of_week' => $dayOfWeek,
        'start_time' => '16:00',
        'end_time' => '18:00',
        'starts_on' => now('UTC')->subWeek()->toDateString(),
    ])->assertCreated();

    $this->postJson('/api/v1/admin/schedule-exceptions', [
        'type' => ScheduleException::TYPE_EXTRA_SESSION,
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'applies_on' => now('UTC')->toDateString(),
        'start_time' => '17:00',
        'end_time' => '18:30',
    ])
        ->assertStatus(409)
        ->assertJsonPath('error_code', 'SCHEDULE_SQUAD_OVERLAP');
});

it('forbids a student from managing templates', function (): void {
    ['tenant' => $tenant, 'squad' => $squad, 'coachProfile' => $coachProfile] = trainingScheduleFixture();
    $studentUser = User::factory()->siswa()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($studentUser, 'siswa');
    Sanctum::actingAs($studentUser);

    $this->postJson('/api/v1/admin/schedule-templates', [
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'day_of_week' => 1,
        'start_time' => '16:00',
        'end_time' => '18:00',
        'starts_on' => now()->toDateString(),
    ])->assertForbidden();
});

it('lists staff schedules and calendar events for the tenant', function (): void {
    ['staff' => $staff, 'squad' => $squad, 'coachProfile' => $coachProfile] = trainingScheduleFixture();
    $dayOfWeek = (int) CarbonImmutable::now('UTC')->format('N');
    Sanctum::actingAs($staff);

    $this->postJson('/api/v1/admin/schedule-templates', [
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'day_of_week' => $dayOfWeek,
        'start_time' => '16:00',
        'end_time' => '18:00',
        'starts_on' => now('UTC')->subWeek()->toDateString(),
    ])->assertCreated();

    $this->getJson('/api/v1/staff/schedules')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', weekdayCountInWindow($dayOfWeek));

    $this->getJson('/api/v1/calendar-events?from=' . now('UTC')->toDateString() . '&to=' . now('UTC')->addWeek()->toDateString())
        ->assertSuccessful();
});

it('lists and updates a template then syncs future scheduled sessions', function (): void {
    ['staff' => $staff, 'squad' => $squad, 'coachProfile' => $coachProfile] = trainingScheduleFixture();
    Sanctum::actingAs($staff);

    $templateId = postWeeklyTemplate($squad, $coachProfile)->assertCreated()->json('data.id');

    $this->getJson('/api/v1/admin/schedule-templates')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $templateId);

    $this->patchJson("/api/v1/admin/schedule-templates/{$templateId}", [
        'location' => 'Lapangan B',
        'start_time' => '16:30',
        'end_time' => '18:30',
    ])->assertSuccessful();

    $session = firstSquadSession($squad);
    expect($session->location)->toBe('Lapangan B');
    expect($session->start_time)->toStartWith('16:30');
});

it('cancels existing scheduled sessions when a holiday is created afterwards', function (): void {
    ['staff' => $staff, 'squad' => $squad, 'coachProfile' => $coachProfile] = trainingScheduleFixture();
    Sanctum::actingAs($staff);
    postWeeklyTemplate($squad, $coachProfile)->assertCreated();

    $session = firstSquadSession($squad);
    expect($session->status)->toBe(TrainingSession::STATUS_SCHEDULED);

    $this->postJson('/api/v1/admin/calendar-events', [
        'type' => CalendarEvent::TYPE_HOLIDAY,
        'title' => 'Libur Mendadak',
        'starts_on' => $session->session_date->toDateString(),
        'ends_on' => $session->session_date->toDateString(),
        'affects_training' => true,
    ])->assertCreated();

    expect($session->refresh()->status)->toBe(TrainingSession::STATUS_CANCELLED);
});

it('lists calendar events and updates an event title', function (): void {
    ['staff' => $staff] = trainingScheduleFixture();
    Sanctum::actingAs($staff);
    $from = now('UTC')->toDateString();
    $to = now('UTC')->addWeek()->toDateString();

    $eventId = $this->postJson('/api/v1/admin/calendar-events', [
        'type' => CalendarEvent::TYPE_EVENT,
        'title' => 'Tryout',
        'starts_on' => $from,
        'ends_on' => $from,
        'affects_training' => false,
    ])->assertCreated()->json('data.id');

    $this->getJson("/api/v1/calendar-events?from={$from}&to={$to}")
        ->assertSuccessful()
        ->assertJsonPath('data.0.id', $eventId)
        ->assertJsonPath('data.0.title', 'Tryout');

    $this->patchJson("/api/v1/admin/calendar-events/{$eventId}", [
        'title' => 'Tryout U-14',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.title', 'Tryout U-14');
});

it('creates an extra session without a template', function (): void {
    ['staff' => $staff, 'squad' => $squad, 'coachProfile' => $coachProfile] = trainingScheduleFixture();
    Sanctum::actingAs($staff);

    $date = now('UTC')->addDay()->toDateString();
    $this->postJson('/api/v1/admin/schedule-exceptions', [
        'type' => ScheduleException::TYPE_EXTRA_SESSION,
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'applies_on' => $date,
        'start_time' => '07:00',
        'end_time' => '08:00',
        'location' => 'Futsal Indoor',
    ])->assertCreated();

    $extra = TrainingSession::withoutGlobalScopes()
        ->where('squad_id', $squad->id)
        ->whereDate('session_date', $date)
        ->first();

    expect($extra)->not->toBeNull();
    expect($extra->schedule_template_id)->toBeNull();
    expect($extra->status)->toBe(TrainingSession::STATUS_SCHEDULED);
});

it('lists exceptions and allows notes-only updates', function (): void {
    ['staff' => $staff, 'squad' => $squad, 'coachProfile' => $coachProfile] = trainingScheduleFixture();
    Sanctum::actingAs($staff);
    postWeeklyTemplate($squad, $coachProfile)->assertCreated();
    $session = firstSquadSession($squad);

    $exceptionId = $this->postJson('/api/v1/admin/schedule-exceptions', [
        'type' => ScheduleException::TYPE_CANCEL,
        'training_session_id' => $session->id,
        'applies_on' => $session->session_date->toDateString(),
        'notes' => 'Hujan',
    ])->assertCreated()->json('data.id');

    $this->getJson('/api/v1/admin/schedule-exceptions')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $exceptionId);

    $this->patchJson("/api/v1/admin/schedule-exceptions/{$exceptionId}", [
        'notes' => 'Hujan deras',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.notes', 'Hujan deras');
});

it('rejects overlapping coach sessions on a different squad', function (): void {
    ['staff' => $staff, 'squad' => $squad, 'coachProfile' => $coachProfile, 'tenant' => $tenant] = trainingScheduleFixture();
    $otherSquad = Squad::factory()->create([
        'tenant_id' => $tenant->id,
        'age_group_id' => $squad->age_group_id,
        'training_period_id' => $squad->training_period_id,
    ]);
    Sanctum::actingAs($staff);
    postWeeklyTemplate($squad, $coachProfile)->assertCreated();

    $this->postJson('/api/v1/admin/schedule-exceptions', [
        'type' => ScheduleException::TYPE_EXTRA_SESSION,
        'squad_id' => $otherSquad->id,
        'coach_profile_id' => $coachProfile->id,
        'applies_on' => now('UTC')->toDateString(),
        'start_time' => '17:00',
        'end_time' => '18:30',
    ])
        ->assertConflict()
        ->assertJsonPath('error_code', 'SCHEDULE_COACH_OVERLAP');
});

it('rejects an invalid time range', function (): void {
    ['staff' => $staff, 'squad' => $squad, 'coachProfile' => $coachProfile] = trainingScheduleFixture();
    Sanctum::actingAs($staff);

    $this->postJson('/api/v1/admin/schedule-exceptions', [
        'type' => ScheduleException::TYPE_EXTRA_SESSION,
        'squad_id' => $squad->id,
        'coach_profile_id' => $coachProfile->id,
        'applies_on' => now('UTC')->addDay()->toDateString(),
        'start_time' => '18:00',
        'end_time' => '17:00',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'SCHEDULE_INVALID_RANGE');
});

it('lets a student read today and a specific day of their squad', function (): void {
    ['tenant' => $tenant, 'squad' => $squad, 'coachProfile' => $coachProfile, 'staff' => $staff] = trainingScheduleFixture();
    Sanctum::actingAs($staff);
    postWeeklyTemplate($squad, $coachProfile)->assertCreated();
    $session = firstSquadSession($squad);
    $studentUser = enrollStudent($tenant, $squad);

    Sanctum::actingAs($studentUser);
    $this->getJson('/api/v1/student/schedules/today')
        ->assertSuccessful()
        ->assertJsonPath('data.sessions.0.squad_id', (string) $squad->id)
        ->assertJsonPath('meta.timezone', 'UTC');

    $this->getJson('/api/v1/student/schedules/day?date=' . $session->session_date->toDateString())
        ->assertSuccessful()
        ->assertJsonPath('data.sessions.0.id', (string) $session->id);

    $this->getJson("/api/v1/training-sessions/{$session->id}")
        ->assertSuccessful()
        ->assertJsonPath('data.id', (string) $session->id);
});

it('lets a coach read day and week of assigned sessions', function (): void {
    ['coachUser' => $coachUser, 'squad' => $squad, 'coachProfile' => $coachProfile, 'staff' => $staff] = trainingScheduleFixture();
    Sanctum::actingAs($staff);
    postWeeklyTemplate($squad, $coachProfile)->assertCreated();
    $session = firstSquadSession($squad);

    Sanctum::actingAs($coachUser);
    $this->getJson('/api/v1/coach/schedules/day?date=' . $session->session_date->toDateString())
        ->assertSuccessful()
        ->assertJsonPath('data.sessions.0.id', (string) $session->id);

    $this->getJson('/api/v1/coach/schedules/week')
        ->assertSuccessful()
        ->assertJsonPath('data.sessions.0.coach_profile_id', (string) $coachProfile->id);
});

it('notifies coach and student on cancel but not on routine generate', function (): void {
    ['tenant' => $tenant, 'squad' => $squad, 'coachUser' => $coachUser, 'coachProfile' => $coachProfile, 'staff' => $staff] = trainingScheduleFixture();
    $studentUser = enrollStudent($tenant, $squad);
    Sanctum::actingAs($staff);

    Notification::fake();
    Event::fake([TrainingScheduleChanged::class]);

    postWeeklyTemplate($squad, $coachProfile)->assertCreated();
    $this->artisan('training-sessions:generate', ['--days' => 14, '--tenant' => $tenant->id])->assertSuccessful();
    Notification::assertNothingSent();
    Event::assertNotDispatched(TrainingScheduleChanged::class);

    $session = firstSquadSession($squad);
    $this->postJson('/api/v1/admin/schedule-exceptions', [
        'type' => ScheduleException::TYPE_CANCEL,
        'training_session_id' => $session->id,
        'applies_on' => $session->session_date->toDateString(),
        'notes' => 'Hujan',
    ])->assertCreated();

    Event::assertDispatched(TrainingScheduleChanged::class);
    Notification::assertSentTo($coachUser, TrainingScheduleChangedNotification::class);
    Notification::assertSentTo($studentUser, TrainingScheduleChangedNotification::class);
});

it('regenerates deleted sessions through the generate command', function (): void {
    ['staff' => $staff, 'squad' => $squad, 'coachProfile' => $coachProfile, 'tenant' => $tenant] = trainingScheduleFixture();
    Sanctum::actingAs($staff);
    postWeeklyTemplate($squad, $coachProfile)->assertCreated();

    $expected = weekdayCountInWindow((int) CarbonImmutable::now('UTC')->format('N'));
    TrainingSession::withoutGlobalScopes()->where('tenant_id', $tenant->id)->delete();

    $this->artisan('training-sessions:generate', ['--days' => 14, '--tenant' => $tenant->id])->assertSuccessful();
    expect(TrainingSession::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count())->toBe($expected);
});

it('registers the daily session generator on the console schedule', function (): void {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('training-sessions:generate')
        ->assertSuccessful();
});
