<?php

use App\Enums\UserRole;
use App\Models\Coach;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('lists coaches from the current tenant', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $coach = Coach::factory()->create(['tenant_id' => $admin->tenant_id]);
    $otherTenantCoach = Coach::factory()->create();

    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/coaches')
        ->assertOk()
        ->assertJsonPath('data.0.id', $coach->id)
        ->assertJsonMissing(['id' => $otherTenantCoach->id]);
});

it('allows an admin to create a coach from a pelatih account', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $coachUser = User::factory()->create([
        'tenant_id' => $admin->tenant_id,
        'role' => UserRole::Pelatih,
    ]);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/coaches', [
        'user_id' => $coachUser->id,
        'name' => 'Pelatih Baru',
        'specialization' => 'Teknik dasar',
        'phone' => '081234567890',
        'join_date' => '2026-08-25',
    ])
        ->assertCreated()
        ->assertJsonPath('data.user_id', $coachUser->id)
        ->assertJsonPath('data.name', 'Pelatih Baru')
        ->assertJsonPath('data.specialization', 'Teknik dasar');
});

it('allows an admin to update a coach in their tenant', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $coach = Coach::factory()->create(['tenant_id' => $admin->tenant_id]);

    Sanctum::actingAs($admin);

    $this->putJson('/api/v1/coaches/' . $coach->id, [
        'name' => 'Pelatih Diperbarui',
        'specialization' => 'Kiper',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Pelatih Diperbarui')
        ->assertJsonPath('data.specialization', 'Kiper');
});

it('rejects non-admin and cross-tenant coach management', function (): void {
    $coachUser = User::factory()->pelatih()->create();
    $coach = Coach::factory()->create(['tenant_id' => $coachUser->tenant_id, 'user_id' => $coachUser->id]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    Sanctum::actingAs($coachUser);

    $this->getJson('/api/v1/coaches')->assertForbidden();
    $this->putJson('/api/v1/coaches/' . $coach->id, ['name' => 'Tidak boleh'])->assertForbidden();

    $otherTenantCoach = Coach::factory()->create();
    Sanctum::actingAs($admin);

    $this->putJson('/api/v1/coaches/' . $otherTenantCoach->id, ['name' => 'Tidak boleh'])
        ->assertNotFound();
});

it('validates coach creation input', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/coaches', [
        'user_id' => $admin->id,
        'name' => null,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['user_id', 'name']);
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
