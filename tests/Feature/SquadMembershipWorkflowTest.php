<?php

use App\Filament\App\Resources\AgeClasses\AgeClassResource;
use App\Filament\App\Resources\Squads\SquadResource;
use App\Models\AgeClass;
use App\Models\Role;
use App\Models\Squad;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SquadMembershipService;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
});

test('age and squad modules use concise consistent names', function (): void {
    expect(AgeClassResource::getNavigationLabel())->toBe('Usia')
        ->and(AgeClassResource::getModelLabel())->toBe('Usia')
        ->and(SquadResource::getNavigationLabel())->toBe('Squad')
        ->and(SquadResource::getModelLabel())->toBe('Squad');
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

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
