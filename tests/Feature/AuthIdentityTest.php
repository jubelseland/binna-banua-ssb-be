<?php

use App\Enums\UserRole;
use App\Identity\IdentityCatalog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\IdentitySeeder;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->withoutMiddleware(ThrottleRequests::class);
});

it('seeds default roles and permissions for each tenant', function (): void {
    $tenant = Tenant::factory()->create();

    (new IdentitySeeder)->seedRolesForTenant($tenant);

    $roleNames = Role::query()
        ->where('tenant_id', $tenant->id)
        ->orderBy('name')
        ->pluck('name')
        ->all();

    expect($roleNames)->toBe(collect(IdentityCatalog::roles())->sort()->values()->all())
        ->and(Permission::query()->count())->toBe(count(IdentityCatalog::permissions()));

    $siswa = Role::query()
        ->where('tenant_id', $tenant->id)
        ->where('name', 'siswa')
        ->first();

    expect($siswa?->permissions->pluck('name')->all())
        ->toContain('student.schedule.view')
        ->toContain('marketplace.order.create');
});

it('allows login with email and username and keeps both tokens active', function (): void {
    $user = User::factory()->siswa()->create([
        'username' => 'siswa.demo',
        'email' => 'siswa@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);
    assignIdentityRole($user, 'siswa');
    Student::factory()->create([
        'tenant_id' => $user->tenant_id,
        'user_id' => $user->id,
        'name' => $user->name,
    ]);

    $first = $this->postJson('/api/v1/auth/login', [
        'login' => 'siswa@ssb.id',
        'password' => 'rahasia123',
    ])->assertSuccessful();

    $second = $this->postJson('/api/v1/auth/login', [
        'login' => 'siswa.demo',
        'password' => 'rahasia123',
    ])->assertSuccessful();

    expect($user->tokens()->count())->toBe(2);

    asDeviceToken($first->json('data.token'))
        ->getJson('/api/v1/auth/me')
        ->assertSuccessful()
        ->assertJsonPath('data.profiles.student.name', $user->name)
        ->assertJsonPath('data.roles.0', 'siswa');

    asDeviceToken($second->json('data.token'))
        ->getJson('/api/v1/auth/me')
        ->assertSuccessful()
        ->assertJsonMissingPath('data.device_session');
});

it('allows admin staff to login to the pwa', function (): void {
    $user = User::factory()->create([
        'email' => 'staff@ssb.id',
        'password' => Hash::make('rahasia123'),
        'role' => UserRole::Admin,
    ]);
    assignIdentityRole($user, 'admin_staff');

    $response = $this->postJson('/api/v1/auth/login', [
        'login' => 'staff@ssb.id',
        'password' => 'rahasia123',
    ]);

    $response->assertSuccessful()
        ->assertJsonPath('data.roles.0', 'admin_staff');

    expect($response->json('data.permissions'))->toContain('staff.student.view');
});

it('rejects orang tua accounts from pwa login', function (): void {
    User::factory()->create([
        'email' => 'ortu@ssb.id',
        'password' => Hash::make('rahasia123'),
        'role' => UserRole::OrangTua,
    ]);

    $this->postJson('/api/v1/auth/login', [
        'login' => 'ortu@ssb.id',
        'password' => 'rahasia123',
    ])
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_ROLE')
        ->assertJsonPath('message', 'Akun orang tua tidak dapat digunakan. Gunakan akun siswa');
});

it('forbids identity endpoints when the account has no tenant', function (): void {
    $user = User::factory()->pelatih()->withoutTenant()->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/auth/me')
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_ROLE')
        ->assertJsonPath('message', 'Akun belum terhubung ke SSB');
});

it('enforces role and permission middleware', function (): void {
    Route::middleware(['api', 'auth:sanctum', 'role:pelatih'])
        ->get('/api/v1/__identity/role-check', fn () => ['ok' => true]);
    Route::middleware(['api', 'auth:sanctum', 'permission:student.schedule.view'])
        ->get('/api/v1/__identity/permission-check', fn () => ['ok' => true]);

    $coach = User::factory()->pelatih()->create();
    $student = User::factory()->siswa()->create();
    assignIdentityRole($coach, 'pelatih');
    assignIdentityRole($student, 'siswa');

    Sanctum::actingAs($coach);
    $this->getJson('/api/v1/__identity/role-check')->assertSuccessful();
    $this->getJson('/api/v1/__identity/permission-check')->assertSuccessful();

    Sanctum::actingAs($student);
    $this->getJson('/api/v1/__identity/role-check')
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_ROLE');
    $this->getJson('/api/v1/__identity/permission-check')->assertSuccessful();

    $staff = User::factory()->create();
    assignIdentityRole($staff, 'admin_finance');
    Sanctum::actingAs($staff);
    $this->getJson('/api/v1/__identity/permission-check')
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_PERMISSION');
});
