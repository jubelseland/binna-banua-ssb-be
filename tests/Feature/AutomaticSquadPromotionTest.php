<?php

use App\Models\AgeClass;
use App\Models\PromotionRun;
use App\Models\Role;
use App\Models\Squad;
use App\Models\SquadProgressionRule;
use App\Models\Student;
use App\Models\StudentSquadMembership;
use App\Models\Tenant;
use App\Models\TrainingPeriod;
use App\Models\User;
use App\Services\AutomaticSquadPromotionService;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
});

test('automatic promotion transfers every active student in a team and is idempotent', function (): void {
    $age12 = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'age' => 12, 'code' => 'u_12_auto', 'name' => 'Under 12']);
    $age13 = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'age' => 13, 'code' => 'u_13_auto', 'name' => 'Under 13']);
    $fromSquad = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $age12->id, 'code' => 'tim_u12_auto']);
    $toSquad = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $age13->id, 'code' => 'tim_u13_auto']);
    $students = Student::factory()->count(2)->create([
        'tenant_id' => $this->tenant->id,
        'birth_date' => '2013-01-02',
    ]);
    $students->each(fn (Student $student): StudentSquadMembership => StudentSquadMembership::factory()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'squad_id' => $fromSquad->id,
        'status' => StudentSquadMembership::STATUS_ACTIVE,
        'starts_at' => '2026-01-01',
    ]));
    SquadProgressionRule::factory()->create([
        'tenant_id' => $this->tenant->id,
        'from_squad_id' => $fromSquad->id,
        'to_squad_id' => $toSquad->id,
        'is_active' => true,
    ]);
    $period = TrainingPeriod::factory()->active()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Musim 2027',
        'start_date' => '2027-01-01',
        'end_date' => '2027-12-31',
        'reference_year' => 2027,
    ]);

    $service = app(AutomaticSquadPromotionService::class);
    $run = $service->runForPeriod($this->tenant, $period);
    $retry = $service->runForPeriod($this->tenant, $period);

    expect($run)->toBeInstanceOf(PromotionRun::class)
        ->and($run->promoted_count)->toBe(2)
        ->and($retry?->id)->toBe($run->id)
        ->and(StudentSquadMembership::query()->where('squad_id', $fromSquad->id)->where('status', StudentSquadMembership::STATUS_ACTIVE)->count())->toBe(0)
        ->and(StudentSquadMembership::query()->where('squad_id', $toSquad->id)->where('status', StudentSquadMembership::STATUS_ACTIVE)->count())->toBe(2)
        ->and(StudentSquadMembership::query()->where('squad_id', $toSquad->id)->where('source', StudentSquadMembership::SOURCE_PROMOTION)->count())->toBe(2)
        ->and(PromotionRun::query()->where('idempotency_key', 'automatic:' . $period->id)->count())->toBe(1);

    $u14 = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'age' => 14, 'code' => 'u_14_auto', 'name' => 'Under 14']);
    $u14Squad = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $u14->id, 'code' => 'tim_u14_auto']);
    SquadProgressionRule::factory()->create([
        'tenant_id' => $this->tenant->id,
        'from_squad_id' => $toSquad->id,
        'to_squad_id' => $u14Squad->id,
        'is_active' => true,
    ]);
    $nextPeriod = TrainingPeriod::factory()->create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Musim 2028',
        'start_date' => '2028-01-01',
        'end_date' => '2028-12-31',
        'reference_year' => 2028,
        'is_active' => false,
    ]);

    $nextRun = $service->runForPeriod($this->tenant, $nextPeriod);

    expect($nextRun?->promoted_count)->toBe(2)
        ->and(StudentSquadMembership::query()->where('squad_id', $u14Squad->id)->where('status', StudentSquadMembership::STATUS_ACTIVE)->count())->toBe(2);
});

test('automatic promotion skips a team without a valid higher age destination', function (): void {
    $age12 = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'age' => 12, 'code' => 'u_12_skip', 'name' => 'Under 12']);
    $fromSquad = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $age12->id]);
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    StudentSquadMembership::factory()->create(['tenant_id' => $this->tenant->id, 'student_id' => $student->id, 'squad_id' => $fromSquad->id, 'status' => StudentSquadMembership::STATUS_ACTIVE]);
    $period = TrainingPeriod::factory()->active()->create(['tenant_id' => $this->tenant->id, 'reference_year' => 2027, 'start_date' => '2027-01-01', 'end_date' => '2027-12-31']);

    $run = app(AutomaticSquadPromotionService::class)->runForPeriod($this->tenant, $period);

    expect($run?->promoted_count)->toBe(0)
        ->and($run?->summary['skipped'])->toHaveCount(1)
        ->and(StudentSquadMembership::query()->where('student_id', $student->id)->where('status', StudentSquadMembership::STATUS_ACTIVE)->value('squad_id'))->toBe($fromSquad->id);
});
