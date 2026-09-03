<?php

use App\Exceptions\ApiException;
use App\Models\AgeClass;
use App\Models\Role;
use App\Models\Squad;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SquadMembershipService;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()
        ->where('tenant_id', $this->tenant->id)
        ->where('code', 'admin')
        ->value('id'));
    $this->actingAs($this->admin);
});

test('list tim page is available from the sidebar route', function (): void {
    $this->get('/app/list-teams')
        ->assertOk()
        ->assertSee('List Tim');
});

test('list tim assigns one or many students whose age matches the team', function (): void {
    $ageClass = AgeClass::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age' => 12,
        'code' => 'u_12',
        'name' => 'Under 12',
    ]);
    $squad = Squad::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age_class_id' => $ageClass->id,
        'name' => 'Tim Utama',
        'code' => 'tim_utama',
    ]);
    $students = Student::factory()->count(2)->create([
        'tenant_id' => $this->tenant->id,
        'birth_date' => now()->subYears(12)->subDay()->toDateString(),
    ]);

    $count = app(SquadMembershipService::class)->assignMany(
        $this->admin,
        $squad,
        $students->pluck('id')->all(),
        ['starts_at' => now()->toDateString()],
    );

    expect($count)->toBe(2)
        ->and($squad->memberships()->where('status', 'active')->count())->toBe(2);
});

test('list tim rejects students outside the team age group', function (): void {
    $ageClass = AgeClass::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age' => 12,
        'code' => 'u_12',
        'name' => 'Under 12',
    ]);
    $squad = Squad::factory()->create([
        'tenant_id' => $this->tenant->id,
        'age_class_id' => $ageClass->id,
    ]);
    $student = Student::factory()->create([
        'tenant_id' => $this->tenant->id,
        'birth_date' => Carbon::now()->subYears(15)->subDay()->toDateString(),
    ]);

    expect(fn (): int => app(SquadMembershipService::class)->assignMany(
        $this->admin,
        $squad,
        [(string) $student->id],
        ['starts_at' => now()->toDateString()],
    ))->toThrow(ApiException::class, 'usia salah satu siswa');
});
