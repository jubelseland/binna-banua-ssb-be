<?php

use App\Models\Employee;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\SystemRoleSeeder;

beforeEach(function (): void {
    $this->seed();
    $this->tenant = Tenant::factory()->create();
    $this->seed(SystemRoleSeeder::class);
});

test('unauthenticated pwa access is rejected', function (): void {
    $this->getJson('/api/v1/pwa/student/me')->assertStatus(401);
});

test('admin cannot access student pwa routes', function (): void {
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->sync([Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id')]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/pwa/student/me')
        ->assertStatus(403);
});

test('student can access own pwa profile', function (): void {
    $student = User::factory()->asStudent()->create(['tenant_id' => $this->tenant->id]);

    expect($student->roleNames())->toBe(['siswa']);
    expect($student->student?->user_id)->toBe($student->id);

    $this->withToken($student->createToken('test')->plainTextToken)
        ->getJson('/api/v1/pwa/student/me')
        ->assertOk()
        ->assertJsonPath('data.user_id', $student->id);
});

test('admin internal access is permission protected', function (): void {
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->sync([Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id')]);
    $adminToken = $admin->createToken('test')->plainTextToken;

    $this->withToken($adminToken)
        ->getJson('/api/v1/admin/employees')
        ->assertOk();

});

test('admin internal access is tenant isolated', function (): void {
    $admin = User::factory()->create(['tenant_id' => $this->tenant->id]);
    $admin->roles()->sync([Role::query()->where('tenant_id', $this->tenant->id)->where('code', 'admin')->value('id')]);
    $otherTenant = Tenant::factory()->create();
    $otherEmployee = Employee::factory()->create(['tenant_id' => $otherTenant->id]);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/admin/employees/' . $otherEmployee->id)
        ->assertNotFound();
});

test('coach cannot access admin employee routes', function (): void {
    $coach = User::factory()->asCoach()->create(['tenant_id' => $this->tenant->id]);

    expect($coach->roleNames())->toBe(['pelatih']);
    expect($coach->hasPermission('employee.view'))->toBeFalse();

    $this->withToken($coach->createToken('test')->plainTextToken)
        ->getJson('/api/v1/admin/employees')
        ->assertStatus(403);
});

test('custom employee role can access the shared pwa shell', function (): void {
    $employeeUser = User::factory()->create(['tenant_id' => $this->tenant->id]);
    Employee::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $employeeUser->id]);
    $customRole = Role::factory()->create([
        'tenant_id' => $this->tenant->id,
        'code' => 'operations_staff',
        'is_system' => false,
    ]);
    $customRole->users()->attach($employeeUser->id);

    $this->withToken($employeeUser->createToken('test')->plainTextToken)
        ->getJson('/api/v1/pwa/me')
        ->assertOk()
        ->assertJsonPath('data.actor_contexts.0', 'employee');
});
