<?php

use App\Enums\UserRole;
use App\Models\AgeGroup;
use App\Models\CoachSquadAssignment;
use App\Models\Squad;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\TrainingPeriod;
use App\Models\User;
use Database\Seeders\SquadSeeder;

function seedDemoTenant(int $studentCount = 6, int $coachCount = 2): Tenant
{
    $tenant = Tenant::factory()->create(['slug' => 'ssb-demo']);

    User::factory()->count($coachCount)->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::Pelatih,
    ]);

    Student::factory()->count($studentCount)->create([
        'tenant_id' => $tenant->id,
        'status' => 'active',
    ]);

    return $tenant;
}

it('creates a training period, age groups, and squads for the demo tenant', function (): void {
    $tenant = seedDemoTenant();

    $this->seed(SquadSeeder::class);

    expect(TrainingPeriod::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('is_active', true)->count())->toBe(1)
        ->and(AgeGroup::withoutGlobalScopes()->where('tenant_id', $tenant->id)->pluck('code')->sort()->values()->all())
        ->toBe(['U-10', 'U-12', 'U-14'])
        ->and(Squad::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count())->toBe(3);
});

it('places every active student into a squad matching their age group birth year', function (): void {
    $tenant = seedDemoTenant(studentCount: 6);

    $this->seed(SquadSeeder::class);

    $memberships = StudentSquadMembership::withoutGlobalScopes()
        ->with(['student', 'squad.ageGroup'])
        ->where('tenant_id', $tenant->id)
        ->get();

    expect($memberships)->toHaveCount(6);

    $memberships->each(function (StudentSquadMembership $membership): void {
        expect($membership->status)->toBe(StudentSquadMembership::STATUS_ACTIVE)
            ->and($membership->ends_at)->toBeNull()
            ->and($membership->student->birth_year)
            ->toBeGreaterThanOrEqual($membership->squad->ageGroup->min_birth_year)
            ->toBeLessThanOrEqual($membership->squad->ageGroup->max_birth_year);
    });
});

it('assigns one head coach per squad', function (): void {
    $tenant = seedDemoTenant(coachCount: 3);

    $this->seed(SquadSeeder::class);

    $assignments = CoachSquadAssignment::withoutGlobalScopes()->where('tenant_id', $tenant->id)->get();

    expect($assignments)->toHaveCount(3)
        ->and($assignments->pluck('assignment_type')->unique()->all())->toBe([CoachSquadAssignment::TYPE_HEAD])
        ->and($assignments->pluck('squad_id')->unique())->toHaveCount(3);
});

it('can run twice without duplicating squads, memberships, or coach assignments', function (): void {
    seedDemoTenant();

    $this->seed(SquadSeeder::class);
    $this->seed(SquadSeeder::class);

    expect(Squad::withoutGlobalScopes()->count())->toBe(3)
        ->and(StudentSquadMembership::withoutGlobalScopes()->count())->toBe(6)
        ->and(CoachSquadAssignment::withoutGlobalScopes()->count())->toBe(3);
});

it('skips seeding when the demo tenant is missing', function (): void {
    $this->seed(SquadSeeder::class);

    expect(Squad::withoutGlobalScopes()->count())->toBe(0);
});
