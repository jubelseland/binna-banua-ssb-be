<?php

use App\Exceptions\ApiException;
use App\Filament\App\Resources\AgeClasses\AgeClassResource;
use App\Filament\App\Resources\AgeClasses\Pages\ManageAgeClasses;
use App\Filament\App\Resources\Squads\Pages\ViewSquad;
use App\Filament\App\Resources\Squads\RelationManagers\ProgressionRulesRelationManager;
use App\Filament\App\Resources\Squads\SquadResource;
use App\Models\AgeClass;
use App\Models\Role;
use App\Models\Squad;
use App\Models\SquadProgressionRule;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SquadMembershipService;
use App\Services\SquadProgressionService;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
    Filament::setCurrentPanel(Filament::getPanel('ssb'));
});

test('age and squad modules use concise consistent names', function (): void {
    expect(AgeClassResource::getNavigationLabel())->toBe('Kelompok Usia')
        ->and(AgeClassResource::getModelLabel())->toBe('Kelompok Usia')
        ->and(SquadResource::getNavigationLabel())->toBe('Data Tim')
        ->and(SquadResource::getModelLabel())->toBe('Data Tim');
});

test('age class creation validates duplicate age within the tenant', function (): void {
    AgeClass::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age' => 14,
    ]);

    Livewire::actingAs($this->admin)
        ->test(ManageAgeClasses::class)
        ->callAction(CreateAction::class, [
            'name' => 'Usia 14 Baru',
            'age' => 14,
            'code' => 'usia_14_baru',
            'is_active' => true,
        ])
        ->assertHasFormErrors(['age' => 'Kelompok usia dengan umur tersebut sudah digunakan.']);

    expect(AgeClass::query()->where('tenant_id', $this->tenant->id)->where('age', 14)->count())->toBe(1);
});

test('student squad membership can be assigned from the student profile', function (): void {
    $student = Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'birth_date' => now()->subYears(11)->toDateString(),
    ]);
    $squad = Squad::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age_class_id' => AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'age' => 11])->id,
    ]);

    $membership = app(SquadMembershipService::class)->assign($this->admin, $student, $squad, [
        'starts_at' => '2026-09-02',
    ]);

    expect($membership->student_id)->toBe($student->id)
        ->and($membership->squad_id)->toBe($squad->id)
        ->and($membership->status)->toBe('active');
});

test('squad progression rules follow one age level at a time', function (): void {
    $age12 = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'age' => 12, 'code' => 'u_12_progression']);
    $age13 = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'age' => 13, 'code' => 'u_13_progression']);
    $age14 = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'age' => 14, 'code' => 'u_14_progression']);
    $u12 = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $age12->id]);
    $u13 = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $age13->id]);
    $u14 = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $age14->id]);
    $service = app(SquadProgressionService::class);

    $rule = $service->save($this->admin, $u12, ['to_squad_id' => $u13->id]);

    expect($rule)->toBeInstanceOf(SquadProgressionRule::class)
        ->and(fn (): SquadProgressionRule => $service->save($this->admin, $u12, ['to_squad_id' => $u14->id]))
        ->toThrow(ApiException::class, 'satu tingkat usia');
});

test('progression destination options show the target age class', function (): void {
    $this->actingAs($this->admin);

    $fromAge = AgeClass::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age' => 12,
        'code' => 'u_12_label',
        'name' => 'Kelompok Usia 12',
    ]);
    $toAge = AgeClass::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age' => 13,
        'code' => 'u_13_label',
        'name' => 'Kelompok Usia 13',
    ]);
    $fromSquad = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $fromAge->id]);
    $toSquad = Squad::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age_class_id' => $toAge->id,
        'name' => 'Tim Utama U13',
    ]);
    $manager = (new ReflectionMethod(ProgressionRulesRelationManager::class, 'formComponents'))
        ->getDeclaringClass()
        ->newInstanceWithoutConstructor();
    $ownerRecord = new ReflectionProperty(ProgressionRulesRelationManager::class, 'ownerRecord');
    $ownerRecord->setAccessible(true);
    $ownerRecord->setValue($manager, $fromSquad);
    $formComponentsMethod = new ReflectionMethod(ProgressionRulesRelationManager::class, 'formComponents');
    $formComponentsMethod->setAccessible(true);
    $components = $formComponentsMethod->invoke($manager);

    expect($components[0]->getOptions())
        ->toMatchArray([$toSquad->id => 'Tim Utama U13 — Kelompok Usia 13 (U-13)']);
});

test('progression tab can manually promote selected students through an active rule', function (): void {
    $age12 = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'age' => 12, 'code' => 'u_12_manual']);
    $age13 = AgeClass::factory()->create(['tenant_id' => $this->tenant->id, 'age' => 13, 'code' => 'u_13_manual']);
    $fromSquad = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $age12->id]);
    $toSquad = Squad::factory()->create(['tenant_id' => $this->tenant->id, 'age_class_id' => $age13->id]);
    $student = Student::factory()->create(['tenant_id' => $this->tenant->id]);
    $membership = $fromSquad->memberships()->create([
        'tenant_id' => $this->tenant->id,
        'student_id' => $student->id,
        'starts_at' => '2026-01-01',
        'status' => 'active',
        'source' => 'manual',
    ]);
    $rule = SquadProgressionRule::factory()->create([
        'tenant_id' => $this->tenant->id,
        'from_squad_id' => $fromSquad->id,
        'to_squad_id' => $toSquad->id,
        'is_active' => true,
    ]);

    Livewire::actingAs($this->admin)
        ->test(ProgressionRulesRelationManager::class, [
            'ownerRecord' => $fromSquad,
            'pageClass' => ViewSquad::class,
        ])
        ->assertTableActionVisible('manualPromotion', $rule)
        ->callAction(TestAction::make('manualPromotion')->table($rule), [
            'student_ids' => [$student->id],
            'starts_at' => '2026-09-23',
            'notes' => 'Backup kenaikan tahunan',
        ])
        ->assertNotified();

    expect($membership->refresh()->status)->toBe('ended')
        ->and($membership->ends_at?->toDateString())->toBe('2026-09-23')
        ->and($toSquad->memberships()->where('student_id', $student->id)->where('status', 'active')->value('source'))
        ->toBe('promotion')
        ->and($toSquad->memberships()->where('student_id', $student->id)->where('status', 'active')->value('notes'))
        ->toBe('Backup kenaikan tahunan');
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
