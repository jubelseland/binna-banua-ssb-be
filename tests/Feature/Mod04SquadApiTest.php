<?php

use App\Models\AgeGroup;
use App\Models\CoachProfile;
use App\Models\CoachSquadAssignment;
use App\Models\Employee;
use App\Models\Squad;
use App\Models\SquadPromotionRun;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\TrainingPeriod;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * @return array{tenant: Tenant, period: TrainingPeriod, ageGroup: AgeGroup, squad: Squad}
 */
function squadFixture(?Tenant $tenant = null, int $minBirthYear = 2010, int $maxBirthYear = 2012, ?int $capacity = 20): array
{
    $tenant ??= Tenant::factory()->create();
    $period = TrainingPeriod::factory()->active()->create(['tenant_id' => $tenant->id]);
    $ageGroup = AgeGroup::factory()->birthYears($minBirthYear, $maxBirthYear)->create(['tenant_id' => $tenant->id]);
    $squad = Squad::factory()->create([
        'tenant_id' => $tenant->id,
        'age_group_id' => $ageGroup->id,
        'training_period_id' => $period->id,
        'capacity' => $capacity,
    ]);

    return ['tenant' => $tenant, 'period' => $period, 'ageGroup' => $ageGroup, 'squad' => $squad];
}

function actingAsStaff(Tenant $tenant): User
{
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($user, 'admin_staff');
    Sanctum::actingAs($user);

    return $user;
}

it('lists age groups and squads for staff within the tenant only', function (): void {
    ['tenant' => $tenant, 'squad' => $squad] = squadFixture();
    squadFixture();

    actingAsStaff($tenant);

    $this->getJson('/api/v1/age-groups')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', (string) $squad->age_group_id);

    $this->getJson('/api/v1/squads')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', (string) $squad->id)
        ->assertJsonPath('data.0.active_members_count', 0);
});

it('shows a squad with its roster and hides squads from other tenants', function (): void {
    ['tenant' => $tenant, 'squad' => $squad] = squadFixture();
    $membership = StudentSquadMembership::factory()->create(['squad_id' => $squad->id]);
    $otherSquad = squadFixture()['squad'];

    actingAsStaff($tenant);

    $this->getJson("/api/v1/squads/{$squad->id}")
        ->assertSuccessful()
        ->assertJsonPath('data.id', (string) $squad->id)
        ->assertJsonPath('data.active_members_count', 1);

    $this->getJson("/api/v1/squads/{$squad->id}/players")
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.student_id', (string) $membership->student_id);

    $this->getJson("/api/v1/squads/{$otherSquad->id}")
        ->assertNotFound()
        ->assertJsonPath('error_code', 'RESOURCE_NOT_FOUND');
});

it('returns the squad history of the signed in student account', function (): void {
    ['tenant' => $tenant, 'squad' => $squad] = squadFixture();
    $user = User::factory()->siswa()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($user, 'siswa');
    $student = Student::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $user->id]);
    StudentSquadMembership::factory()->create(['squad_id' => $squad->id, 'student_id' => $student->id]);

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/student/squads')
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.squad_id', (string) $squad->id);
});

it('forbids a student from reading another squad roster', function (): void {
    ['tenant' => $tenant, 'squad' => $squad] = squadFixture();
    $user = User::factory()->siswa()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($user, 'siswa');

    Sanctum::actingAs($user);

    $this->getJson("/api/v1/squads/{$squad->id}/players")
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_PERMISSION');
});

it('moves a student to a new squad and keeps the previous membership as history', function (): void {
    ['tenant' => $tenant, 'squad' => $from, 'ageGroup' => $ageGroup, 'period' => $period] = squadFixture();
    $to = Squad::factory()->create([
        'tenant_id' => $tenant->id,
        'age_group_id' => $ageGroup->id,
        'training_period_id' => $period->id,
    ]);
    $student = Student::factory()->create(['tenant_id' => $tenant->id]);
    $original = StudentSquadMembership::factory()->create([
        'squad_id' => $from->id,
        'student_id' => $student->id,
    ]);

    actingAsStaff($tenant);

    $this->postJson('/api/v1/admin/squad-memberships', [
        'student_id' => $student->id,
        'squad_id' => $to->id,
        'starts_at' => now()->toDateString(),
    ])
        ->assertCreated()
        ->assertJsonPath('data.squad_id', (string) $to->id)
        ->assertJsonPath('data.status', StudentSquadMembership::STATUS_ACTIVE);

    expect($original->refresh()->status)->toBe(StudentSquadMembership::STATUS_TRANSFERRED)
        ->and($original->ends_at)->not->toBeNull()
        ->and(StudentSquadMembership::withoutGlobalScopes()->where('student_id', $student->id)->count())->toBe(2);
});

it('rejects assigning a student to a squad that is already full', function (): void {
    ['tenant' => $tenant, 'squad' => $squad] = squadFixture(capacity: 1);
    StudentSquadMembership::factory()->create(['squad_id' => $squad->id]);
    $student = Student::factory()->create(['tenant_id' => $tenant->id]);

    actingAsStaff($tenant);

    $this->postJson('/api/v1/admin/squad-memberships', [
        'student_id' => $student->id,
        'squad_id' => $squad->id,
    ])
        ->assertStatus(409)
        ->assertJsonPath('error_code', 'SQUAD_CAPACITY_FULL');
});

it('rejects assigning a student to the squad they already belong to', function (): void {
    ['tenant' => $tenant, 'squad' => $squad] = squadFixture();
    $student = Student::factory()->create(['tenant_id' => $tenant->id]);
    StudentSquadMembership::factory()->create(['squad_id' => $squad->id, 'student_id' => $student->id]);

    actingAsStaff($tenant);

    $this->postJson('/api/v1/admin/squad-memberships', [
        'student_id' => $student->id,
        'squad_id' => $squad->id,
    ])
        ->assertStatus(409)
        ->assertJsonPath('error_code', 'MEMBERSHIP_ALREADY_ACTIVE');
});

it('closes a membership and refuses an end date before the start date', function (): void {
    ['tenant' => $tenant, 'squad' => $squad] = squadFixture();
    $membership = StudentSquadMembership::factory()->create([
        'squad_id' => $squad->id,
        'starts_at' => now()->subMonth()->toDateString(),
    ]);

    actingAsStaff($tenant);

    $this->patchJson("/api/v1/admin/squad-memberships/{$membership->id}", [
        'ends_at' => now()->subYear()->toDateString(),
    ])
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'MEMBERSHIP_INVALID_RANGE');

    $this->patchJson("/api/v1/admin/squad-memberships/{$membership->id}", [
        'ends_at' => now()->toDateString(),
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.status', StudentSquadMembership::STATUS_ENDED);
});

it('assigns coaches to a squad and blocks a second active head coach', function (): void {
    ['tenant' => $tenant, 'squad' => $squad] = squadFixture();
    $head = CoachProfile::factory()->create([
        'tenant_id' => $tenant->id,
        'employee_id' => Employee::factory()->create(['tenant_id' => $tenant->id, 'employee_type' => 'coach'])->id,
    ]);
    $assistant = CoachProfile::factory()->create([
        'tenant_id' => $tenant->id,
        'employee_id' => Employee::factory()->create(['tenant_id' => $tenant->id, 'employee_type' => 'coach'])->id,
    ]);

    actingAsStaff($tenant);

    $this->postJson('/api/v1/admin/coach-squad-assignments', [
        'squad_id' => $squad->id,
        'coach_profile_id' => $head->id,
        'assignment_type' => CoachSquadAssignment::TYPE_HEAD,
    ])
        ->assertCreated()
        ->assertJsonPath('data.assignment_type', CoachSquadAssignment::TYPE_HEAD);

    $this->postJson('/api/v1/admin/coach-squad-assignments', [
        'squad_id' => $squad->id,
        'coach_profile_id' => $assistant->id,
        'assignment_type' => CoachSquadAssignment::TYPE_HEAD,
    ])
        ->assertStatus(409)
        ->assertJsonPath('error_code', 'HEAD_COACH_EXISTS');

    $this->postJson('/api/v1/admin/coach-squad-assignments', [
        'squad_id' => $squad->id,
        'coach_profile_id' => $assistant->id,
        'assignment_type' => CoachSquadAssignment::TYPE_ASSISTANT,
    ])->assertCreated();

    $this->postJson('/api/v1/admin/coach-squad-assignments', [
        'squad_id' => $squad->id,
        'coach_profile_id' => $assistant->id,
        'assignment_type' => CoachSquadAssignment::TYPE_ASSISTANT,
    ])
        ->assertStatus(409)
        ->assertJsonPath('error_code', 'COACH_ALREADY_ASSIGNED');
});

it('previews promotion targets per birth year without writing anything', function (): void {
    ['tenant' => $tenant, 'squad' => $u12, 'period' => $period] = squadFixture(minBirthYear: 2012, maxBirthYear: 2012);
    $olderGroup = AgeGroup::factory()->birthYears(2010, 2010)->create(['tenant_id' => $tenant->id]);
    $u14 = Squad::factory()->create([
        'tenant_id' => $tenant->id,
        'age_group_id' => $olderGroup->id,
        'training_period_id' => $period->id,
    ]);

    $promoted = Student::factory()->create(['tenant_id' => $tenant->id, 'birth_year' => 2010]);
    StudentSquadMembership::factory()->create(['squad_id' => $u12->id, 'student_id' => $promoted->id]);
    $unchanged = Student::factory()->create(['tenant_id' => $tenant->id, 'birth_year' => 2012]);
    StudentSquadMembership::factory()->create(['squad_id' => $u12->id, 'student_id' => $unchanged->id]);
    Student::factory()->create(['tenant_id' => $tenant->id, 'birth_year' => 1999]);

    actingAsStaff($tenant);

    $response = $this->getJson('/api/v1/admin/promotions/preview')
        ->assertSuccessful()
        ->assertJsonPath('meta.promoted', 1)
        ->assertJsonPath('meta.unchanged', 1)
        ->assertJsonPath('meta.skipped', 1);

    $items = collect($response->json('data.items'))->keyBy('student_id');

    expect($items[(string) $promoted->id]['target_squad_id'])->toBe((string) $u14->id)
        ->and($items[(string) $unchanged->id]['action'])->toBe('unchanged')
        ->and(StudentSquadMembership::withoutGlobalScopes()->count())->toBe(2);
});

it('runs a promotion transactionally and stays idempotent for the same key', function (): void {
    ['tenant' => $tenant, 'squad' => $u12, 'period' => $period] = squadFixture(minBirthYear: 2012, maxBirthYear: 2012);
    $olderGroup = AgeGroup::factory()->birthYears(2010, 2010)->create(['tenant_id' => $tenant->id]);
    $u14 = Squad::factory()->create([
        'tenant_id' => $tenant->id,
        'age_group_id' => $olderGroup->id,
        'training_period_id' => $period->id,
    ]);
    $student = Student::factory()->create(['tenant_id' => $tenant->id, 'birth_year' => 2010]);
    $previous = StudentSquadMembership::factory()->create(['squad_id' => $u12->id, 'student_id' => $student->id]);

    actingAsStaff($tenant);

    $this->postJson('/api/v1/admin/promotions', ['idempotency_key' => 'promosi-2026'])
        ->assertCreated()
        ->assertJsonPath('data.promoted_count', 1);

    expect($previous->refresh()->status)->toBe(StudentSquadMembership::STATUS_TRANSFERRED);

    $active = StudentSquadMembership::withoutGlobalScopes()
        ->where('student_id', $student->id)
        ->whereNull('ends_at')
        ->sole();

    expect((string) $active->squad_id)->toBe((string) $u14->id);

    $this->postJson('/api/v1/admin/promotions', ['idempotency_key' => 'promosi-2026'])
        ->assertCreated()
        ->assertJsonPath('data.promoted_count', 1);

    expect(SquadPromotionRun::withoutGlobalScopes()->count())->toBe(1)
        ->and(StudentSquadMembership::withoutGlobalScopes()->where('student_id', $student->id)->count())->toBe(2);
});

it('requires the promotion permission and an idempotency key', function (): void {
    ['tenant' => $tenant] = squadFixture();

    $coach = User::factory()->pelatih()->create(['tenant_id' => $tenant->id]);
    assignIdentityRole($coach, 'pelatih');
    Sanctum::actingAs($coach);

    $this->postJson('/api/v1/admin/promotions', ['idempotency_key' => 'coba'])
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_PERMISSION');

    actingAsStaff($tenant);

    $this->postJson('/api/v1/admin/promotions', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('idempotency_key');
});
