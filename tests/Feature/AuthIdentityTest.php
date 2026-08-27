<?php

use App\Enums\UserRole;
use App\Identity\IdentityCatalog;
use App\Models\Coach;
use App\Models\DeviceSession;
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

it('keeps the first device session when logging in from a second device', function (): void {
    $user = User::factory()->siswa()->create([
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
        'email' => 'siswa@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Android Samsung',
        'platform' => 'android',
    ])->assertSuccessful();

    $second = $this->postJson('/api/v1/auth/login', [
        'email' => 'siswa@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'iPhone 15',
        'platform' => 'ios',
    ])->assertSuccessful();

    expect($user->tokens()->count())->toBe(2)
        ->and($user->deviceSessions()->whereNull('revoked_at')->count())->toBe(2);

    asDeviceToken($first->json('data.token'))
        ->getJson('/api/v1/auth/me')
        ->assertSuccessful()
        ->assertJsonPath('data.profiles.student.name', $user->name)
        ->assertJsonPath('data.device_session.device_name', 'Android Samsung')
        ->assertJsonPath('data.roles.0', 'siswa');

    asDeviceToken($second->json('data.token'))
        ->getJson('/api/v1/auth/me')
        ->assertSuccessful()
        ->assertJsonPath('data.device_session.device_name', 'iPhone 15');
});

it('allows admin staff to login to the pwa', function (): void {
    $user = User::factory()->create([
        'email' => 'staff@ssb.id',
        'password' => Hash::make('rahasia123'),
        'role' => UserRole::Admin,
    ]);
    assignIdentityRole($user, 'admin_staff');

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'staff@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Chrome macOS',
        'platform' => 'web',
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
        'email' => 'ortu@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Chrome',
    ])
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_ROLE')
        ->assertJsonPath('message', 'Akun orang tua tidak dapat digunakan. Gunakan akun siswa');
});

it('logs out all devices', function (): void {
    $user = User::factory()->pelatih()->create([
        'email' => 'pelatih@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);
    assignIdentityRole($user, 'pelatih');
    Coach::factory()->create([
        'tenant_id' => $user->tenant_id,
        'user_id' => $user->id,
        'name' => $user->name,
    ]);

    $firstToken = $this->postJson('/api/v1/auth/login', [
        'email' => 'pelatih@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Phone',
    ])->json('data.token');

    $secondToken = $this->postJson('/api/v1/auth/login', [
        'email' => 'pelatih@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Tablet',
    ])->json('data.token');

    asDeviceToken($firstToken)
        ->postJson('/api/v1/auth/logout-all-devices')
        ->assertSuccessful()
        ->assertJsonPath('message', 'Logout dari semua perangkat berhasil');

    expect($user->fresh()->tokens)->toHaveCount(0)
        ->and($user->deviceSessions()->whereNull('revoked_at')->count())->toBe(0);

    asDeviceToken($secondToken)
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();
});

it('revokes another device owned by the user', function (): void {
    $user = User::factory()->pelatih()->create([
        'email' => 'pelatih@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);
    assignIdentityRole($user, 'pelatih');

    $phone = $this->postJson('/api/v1/auth/login', [
        'email' => 'pelatih@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Phone',
    ])->assertSuccessful();

    $tablet = $this->postJson('/api/v1/auth/login', [
        'email' => 'pelatih@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Tablet',
    ])->assertSuccessful();

    $tabletSessionId = $tablet->json('data.device_session.id');

    asDeviceToken($phone->json('data.token'))
        ->deleteJson('/api/v1/auth/devices/' . $tabletSessionId)
        ->assertSuccessful()
        ->assertJsonPath('message', 'Sesi perangkat berhasil dicabut');

    asDeviceToken($tablet->json('data.token'))
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();

    asDeviceToken($phone->json('data.token'))
        ->getJson('/api/v1/auth/me')
        ->assertSuccessful();
});

it('does not allow revoking another users device', function (): void {
    $owner = User::factory()->pelatih()->create([
        'email' => 'owner@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);
    $other = User::factory()->pelatih()->create([
        'email' => 'other@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);
    assignIdentityRole($owner, 'pelatih');
    assignIdentityRole($other, 'pelatih');

    $ownerLogin = $this->postJson('/api/v1/auth/login', [
        'email' => 'owner@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Phone',
    ])->assertSuccessful();

    $otherLogin = $this->postJson('/api/v1/auth/login', [
        'email' => 'other@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Phone',
    ])->assertSuccessful();

    asDeviceToken($otherLogin->json('data.token'))
        ->deleteJson('/api/v1/auth/devices/' . $ownerLogin->json('data.device_session.id'))
        ->assertNotFound()
        ->assertJsonPath('error_code', 'RESOURCE_NOT_FOUND');
});

it('rejects revoking a device that is already revoked', function (): void {
    $user = User::factory()->pelatih()->create([
        'email' => 'pelatih@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);
    assignIdentityRole($user, 'pelatih');

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => 'pelatih@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Phone',
    ])->assertSuccessful();

    $session = DeviceSession::query()->findOrFail($login->json('data.device_session.id'));
    $session->forceFill(['revoked_at' => now()])->save();

    asDeviceToken($login->json('data.token'))
        ->deleteJson('/api/v1/auth/devices/' . $session->id)
        ->assertConflict()
        ->assertJsonPath('error_code', 'CONFLICT_STATE');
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

it('lists only the current users active device sessions', function (): void {
    $user = User::factory()->pelatih()->create([
        'email' => 'pelatih@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);
    $other = User::factory()->pelatih()->create([
        'email' => 'other@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);
    assignIdentityRole($user, 'pelatih');
    assignIdentityRole($other, 'pelatih');

    $first = $this->postJson('/api/v1/auth/login', [
        'email' => 'pelatih@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Phone',
    ])->assertSuccessful();

    $this->postJson('/api/v1/auth/login', [
        'email' => 'pelatih@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Tablet',
    ])->assertSuccessful();

    $otherLogin = $this->postJson('/api/v1/auth/login', [
        'email' => 'other@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Other Phone',
    ])->assertSuccessful();

    $response = asDeviceToken($first->json('data.token'))
        ->getJson('/api/v1/auth/devices')
        ->assertSuccessful()
        ->assertJsonPath('message', 'Daftar perangkat berhasil diambil');

    expect($response->json('data'))->toHaveCount(2)
        ->and(collect($response->json('data'))->pluck('device_name')->all())
        ->toContain('Phone')
        ->toContain('Tablet')
        ->not->toContain('Other Phone')
        ->and(collect($response->json('data'))->firstWhere('is_current', true)['device_name'] ?? null)
        ->toBe('Phone');

    asDeviceToken($otherLogin->json('data.token'))
        ->getJson('/api/v1/auth/devices')
        ->assertSuccessful()
        ->assertJsonPath('data.0.device_name', 'Other Phone');
});

it('stores and clears an fcm token on the current device session', function (): void {
    $user = User::factory()->pelatih()->create([
        'email' => 'pelatih@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);
    assignIdentityRole($user, 'pelatih');

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => 'pelatih@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Phone',
        'platform' => 'android',
    ])->assertSuccessful();

    asDeviceToken($login->json('data.token'))
        ->postJson('/api/v1/fcm-token', ['fcm_token' => 'fcm-phone-token'])
        ->assertSuccessful()
        ->assertJsonPath('message', 'Token FCM berhasil disimpan')
        ->assertJsonPath('data.has_fcm', true)
        ->assertJsonPath('data.is_current', true);

    expect(DeviceSession::query()->find($login->json('data.device_session.id'))?->fcm_token)
        ->toBe('fcm-phone-token');

    asDeviceToken($login->json('data.token'))
        ->deleteJson('/api/v1/fcm-token')
        ->assertSuccessful()
        ->assertJsonPath('message', 'Token FCM berhasil dihapus');

    expect(DeviceSession::query()->find($login->json('data.device_session.id'))?->fcm_token)
        ->toBeNull();
});

it('moves an fcm token to the latest device when registered again', function (): void {
    $user = User::factory()->pelatih()->create([
        'email' => 'pelatih@ssb.id',
        'password' => Hash::make('rahasia123'),
    ]);
    assignIdentityRole($user, 'pelatih');

    $phone = $this->postJson('/api/v1/auth/login', [
        'email' => 'pelatih@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Phone',
    ])->assertSuccessful();

    $tablet = $this->postJson('/api/v1/auth/login', [
        'email' => 'pelatih@ssb.id',
        'password' => 'rahasia123',
        'device_name' => 'Tablet',
    ])->assertSuccessful();

    asDeviceToken($phone->json('data.token'))
        ->postJson('/api/v1/fcm-token', ['fcm_token' => 'shared-fcm'])
        ->assertSuccessful();

    asDeviceToken($tablet->json('data.token'))
        ->postJson('/api/v1/fcm-token', ['fcm_token' => 'shared-fcm'])
        ->assertSuccessful();

    expect(DeviceSession::query()->find($phone->json('data.device_session.id'))?->fcm_token)->toBeNull()
        ->and(DeviceSession::query()->find($tablet->json('data.device_session.id'))?->fcm_token)->toBe('shared-fcm');
});
