<?php

use App\Models\DeviceSession;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

it('creates tenant settings, rbac, and device sessions for a tenant user', function (): void {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $settings = TenantSetting::factory()->create(['tenant_id' => $tenant->id]);
    $role = Role::factory()->create([
        'tenant_id' => $tenant->id,
        'name' => 'pelatih',
    ]);
    $permission = Permission::factory()->create([
        'name' => 'student.schedule.view',
    ]);
    $session = DeviceSession::factory()->create([
        'user_id' => $user->id,
    ]);

    $role->permissions()->attach($permission);
    $user->roles()->attach($role);

    expect(Str::isUuid($settings->id))->toBeTrue()
        ->and(Str::isUuid($role->id))->toBeTrue()
        ->and(Str::isUuid($permission->id))->toBeTrue()
        ->and(Str::isUuid($session->id))->toBeTrue()
        ->and($tenant->settings->is($settings))->toBeTrue()
        ->and($tenant->roles)->toHaveCount(1)
        ->and($user->tenant->is($tenant))->toBeTrue()
        ->and($user->roles->first()?->is($role))->toBeTrue()
        ->and($role->permissions->first()?->is($permission))->toBeTrue()
        ->and($user->deviceSessions->first()?->is($session))->toBeTrue()
        ->and($settings->timezone)->toBe('Asia/Makassar')
        ->and($settings->attendance_face_matching_enabled)->toBeTrue();

    $this->assertModelExists($settings);
    $this->assertModelExists($role);
    $this->assertModelExists($permission);
    $this->assertModelExists($session);
});

it('adds identity tables and user last login column', function (): void {
    expect(Schema::hasTable('tenant_settings'))->toBeTrue()
        ->and(Schema::hasTable('roles'))->toBeTrue()
        ->and(Schema::hasTable('permissions'))->toBeTrue()
        ->and(Schema::hasTable('user_roles'))->toBeTrue()
        ->and(Schema::hasTable('role_permissions'))->toBeTrue()
        ->and(Schema::hasTable('device_sessions'))->toBeTrue()
        ->and(Schema::hasColumn('device_sessions', 'fcm_token'))->toBeTrue()
        ->and(Schema::hasColumn('device_sessions', 'device_name'))->toBeFalse()
        ->and(Schema::hasColumn('device_sessions', 'platform'))->toBeFalse()
        ->and(Schema::hasColumn('users', 'username'))->toBeTrue()
        ->and(Schema::hasColumn('users', 'last_login_at'))->toBeTrue()
        ->and(Schema::hasColumn('tenants', 'logo_path'))->toBeTrue()
        ->and(Schema::hasColumn('tenants', 'logo_url'))->toBeFalse();
});
