<?php

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('lists users from the current tenant and filters by role', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $coach = User::factory()->create([
        'tenant_id' => $admin->tenant_id,
        'role' => UserRole::Pelatih,
    ]);
    $parent = User::factory()->create([
        'tenant_id' => $admin->tenant_id,
        'role' => UserRole::OrangTua,
    ]);
    $otherTenantUser = User::factory()->create(['role' => UserRole::Pelatih]);

    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/users?role=pelatih')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.0.id', $coach->id)
        ->assertJsonMissing(['id' => $parent->id])
        ->assertJsonMissing(['id' => $otherTenantUser->id]);
});

it('allows an admin to create a user in their tenant', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/users', [
        'name' => 'Pelatih API',
        'username' => 'pelatih-api',
        'email' => 'pelatih.api@example.com',
        'phone' => '081234567890',
        'password' => 'password-rahasia',
        'password_confirmation' => 'password-rahasia',
        'role' => 'pelatih',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('data.name', 'Pelatih API')
        ->assertJsonPath('data.username', 'pelatih-api')
        ->assertJsonPath('data.role', 'pelatih')
        ->assertJsonPath('data.is_active', true);

    $createdUser = User::query()->where('email', 'pelatih.api@example.com')->firstOrFail();

    expect($createdUser->tenant_id)->toBe($admin->tenant_id)
        ->and(password_verify('password-rahasia', $createdUser->password))->toBeTrue();
});

it('allows an admin to update a user in their tenant', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $managedUser = User::factory()->create([
        'tenant_id' => $admin->tenant_id,
        'role' => UserRole::Pelatih,
    ]);

    Sanctum::actingAs($admin);

    $this->putJson('/api/v1/users/' . $managedUser->id, [
        'name' => 'Pelatih Diperbarui',
        'role' => 'orang_tua',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Pelatih Diperbarui')
        ->assertJsonPath('data.role', 'orang_tua');
});

it('deactivates a user and revokes their tokens', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $managedUser = User::factory()->create([
        'tenant_id' => $admin->tenant_id,
        'role' => UserRole::Pelatih,
    ]);
    $managedUser->createToken('pwa');

    Sanctum::actingAs($admin);

    $this->patchJson('/api/v1/users/' . $managedUser->id . '/deactivate')
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    expect($managedUser->fresh()->is_active)->toBeFalse()
        ->and($managedUser->fresh()->tokens)->toHaveCount(0);
});

it('rejects non-admins and cross-tenant user management', function (): void {
    $tenant = Tenant::factory()->create();
    $coach = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::Pelatih,
    ]);
    $otherUser = User::factory()->create(['role' => UserRole::Pelatih]);

    Sanctum::actingAs($coach);

    $this->getJson('/api/v1/users')->assertForbidden();
    $this->putJson('/api/v1/users/' . $otherUser->id, ['name' => 'Tidak boleh'])->assertForbidden();
});

it('does not expose users from another tenant to an admin', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $otherTenantUser = User::factory()->create(['role' => UserRole::Pelatih]);

    Sanctum::actingAs($admin);

    $this->putJson('/api/v1/users/' . $otherTenantUser->id, [
        'name' => 'Tidak boleh',
    ])->assertNotFound();

    $this->patchJson('/api/v1/users/' . $otherTenantUser->id . '/deactivate')
        ->assertNotFound();
});

it('validates user creation input', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/users', [
        'name' => null,
        'username' => null,
        'email' => 'invalid-email',
        'password' => 'short',
        'password_confirmation' => 'different',
        'role' => 'invalid-role',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['name', 'username', 'email', 'password', 'role']);
});
