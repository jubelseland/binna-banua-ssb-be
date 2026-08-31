<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::query()->where('slug', 'development')->firstOrFail();
    $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $this->admin->roles()->attach(Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id'));
    $this->adminToken = $this->admin->createToken('phase-12-integration')->plainTextToken;
});

test('public student registration reaches an authenticatable accepted student exactly once', function (): void {
    $registration = $this->withHeaders(['X-Tenant-Slug' => $this->tenant->slug])
        ->postJson('/api/v1/public/students/register', [
            'name' => 'Phase 12 Student',
            'birth_date' => '2015-05-01',
            'gender' => 'female',
            'address' => 'Phase 12 Address',
            'tenant_id' => Tenant::factory()->create()->id,
            'user_id' => User::factory()->create()->id,
            'registration_status' => 'accepted',
            'player_status' => 'active',
            'reviewed_by' => User::factory()->create()->id,
        ])
        ->assertCreated()
        ->json('data');
    $student = Student::query()->findOrFail($registration['id']);

    expect($student->user_id)->toBeNull()
        ->and($student->registration_status)->toBe('submitted')
        ->and($student->player_status)->toBe('pending');

    $this->withToken($this->adminToken)
        ->postJson('/api/v1/admin/students/' . $student->id . '/accept')
        ->assertOk();
    $student->refresh();
    $user = User::query()->findOrFail($student->user_id);
    $user->update(['password' => Hash::make('student-password')]);

    $usersAfterAccept = User::query()->where('id', $user->id)->count();
    $this->withToken($this->adminToken)
        ->postJson('/api/v1/admin/students/' . $student->id . '/accept')
        ->assertOk();

    expect(User::query()->whereKey($user->id)->count())->toBe($usersAfterAccept)
        ->and($student->refresh()->user_id)->toBe($user->id)
        ->and($user->refresh()->roles()->where('code', 'siswa')->count())->toBe(1);

    $login = $this->postJson('/api/v1/auth/login', [
        'login' => $user->username,
        'password' => 'student-password',
    ])->assertOk();
    $studentToken = $login->json('data.token');

    $this->app['auth']->forgetGuards();
    $this->withToken($studentToken)
        ->getJson('/api/v1/pwa/student/me')
        ->assertOk()
        ->assertJsonPath('data.id', $student->id);

    $this->app['auth']->forgetGuards();
    $this->actingAs($user, 'web')
        ->get('/app/' . $this->tenant->slug . '/dashboard')
        ->assertForbidden();
});

test('rejected student never receives an account and foreign tenant admin cannot accept it', function (): void {
    $registration = $this->withHeaders(['X-Tenant-Slug' => $this->tenant->slug])
        ->postJson('/api/v1/public/students/register', [
            'name' => 'Rejected Phase 12 Student',
            'birth_date' => '2015-06-01',
            'gender' => 'male',
            'address' => 'Phase 12 Address',
        ])
        ->assertCreated()
        ->json('data');

    $otherTenant = Tenant::factory()->create();
    $otherAdmin = User::factory()->create(['tenant_id' => $otherTenant->id]);
    $otherRole = Role::factory()->create(['tenant_id' => $otherTenant->id, 'code' => 'admin', 'name' => 'Administrator', 'is_system' => true]);
    $otherRole->permissions()->attach(Permission::query()->where('code', 'student.registration.accept')->value('id'));
    $otherRole->users()->attach($otherAdmin->id);
    $otherToken = $otherAdmin->createToken('phase-12-integration')->plainTextToken;

    $this->app['auth']->forgetGuards();
    $this->withToken($otherToken)
        ->postJson('/api/v1/admin/students/' . $registration['id'] . '/accept')
        ->assertNotFound();

    $student = Student::query()->findOrFail($registration['id']);
    expect($student->user_id)->toBeNull()->and($student->registration_status)->toBe('submitted');

    $this->app['auth']->forgetGuards();
    $this->withToken($this->adminToken)
        ->postJson('/api/v1/admin/students/' . $student->id . '/reject')
        ->assertOk();

    expect($student->refresh()->user_id)->toBeNull()
        ->and($student->registration_status)->toBe('rejected')
        ->and(User::query()->where('tenant_id', $this->tenant->id)->where('name', $student->name)->exists())->toBeFalse();
});
