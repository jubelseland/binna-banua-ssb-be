<?php

use App\Enums\AgeCategory;
use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Coach;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('lists batches from the current tenant and filters by age category', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $matchingBatch = Batch::factory()->create([
        'tenant_id' => $admin->tenant_id,
        'age_category' => AgeCategory::Ku10,
    ]);
    $otherBatch = Batch::factory()->create([
        'tenant_id' => $admin->tenant_id,
        'age_category' => AgeCategory::Ku12,
    ]);
    $otherTenantBatch = Batch::factory()->create(['age_category' => AgeCategory::Ku10]);

    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/batches?age_category=U-10')
        ->assertOk()
        ->assertJsonPath('data.0.id', $matchingBatch->id)
        ->assertJsonMissing(['id' => $otherBatch->id])
        ->assertJsonMissing(['id' => $otherTenantBatch->id]);
});

it('allows an admin to create a batch in their tenant', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $coachUser = User::factory()->create([
        'tenant_id' => $admin->tenant_id,
        'role' => UserRole::Pelatih,
    ]);
    $coach = Coach::factory()->create([
        'tenant_id' => $admin->tenant_id,
        'user_id' => $coachUser->id,
        'name' => 'Pelatih API',
    ]);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/batches', [
        'name' => 'U-10 Pagi',
        'age_category' => 'U-10',
        'coach_id' => $coach->id,
        'description' => 'Latihan pagi',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'U-10 Pagi')
        ->assertJsonPath('data.age_category', 'U-10')
        ->assertJsonPath('data.coach.id', $coach->id);

    expect(Batch::query()->where([
        'tenant_id' => $admin->tenant_id,
        'name' => 'U-10 Pagi',
    ])->exists())->toBeTrue();
});

it('allows an admin to update a batch in their tenant', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $batch = Batch::factory()->create(['tenant_id' => $admin->tenant_id]);

    Sanctum::actingAs($admin);

    $this->putJson('/api/v1/batches/' . $batch->id, [
        'name' => 'U-12 Sore',
        'age_category' => 'U-12',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'U-12 Sore')
        ->assertJsonPath('data.age_category', 'U-12');
});

it('rejects non-admin batch management and cross-tenant updates', function (): void {
    $coach = User::factory()->pelatih()->create();
    $batch = Batch::factory()->create();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $otherTenantBatch = Batch::factory()->create(['tenant_id' => $admin->tenant_id]);

    Sanctum::actingAs($coach);

    $this->getJson('/api/v1/batches')->assertForbidden();
    $this->putJson('/api/v1/batches/' . $batch->id, ['name' => 'Tidak boleh'])->assertForbidden();

    Sanctum::actingAs($admin);

    $this->putJson('/api/v1/batches/' . $batch->id, ['name' => 'Tidak boleh'])->assertNotFound();
    expect($otherTenantBatch->tenant_id)->toBe($admin->tenant_id);
});

it('validates batch creation input', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/batches', [
        'name' => null,
        'age_category' => 'U-99',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'age_category']);
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
