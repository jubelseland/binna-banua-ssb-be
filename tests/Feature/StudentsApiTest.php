<?php

use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\ParentStudent;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function createStudentForTenant(Tenant $tenant, ?string $name = null): Student
{
    $batch = Batch::factory()->create(['tenant_id' => $tenant->id]);

    return Student::factory()->create([
        'tenant_id' => $tenant->id,
        'batch_id' => $batch->id,
        'name' => $name ?? fake()->name(),
    ]);
}

it('lists students for admin and scopes results to the current tenant', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    $student = createStudentForTenant($tenant, 'Siswa Tenant Aktif');
    createStudentForTenant(Tenant::factory()->create(), 'Siswa Tenant Lain');

    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/students?per_page=10')
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Data siswa berhasil diambil')
        ->assertJsonPath('data.0.id', (string) $student->id)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.per_page', 10);
});

it('creates a student for an admin and assigns the admin tenant', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    $studentUser = User::factory()->create(['tenant_id' => $tenant->id]);
    $batch = Batch::factory()->create(['tenant_id' => $tenant->id]);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/students', [
        'user_id' => $studentUser->id,
        'batch_id' => $batch->id,
        'name' => 'Pemain Baru',
        'birthdate' => '2016-05-10',
        'gender' => 'L',
        'join_date' => '2026-08-19',
    ])
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Siswa berhasil ditambahkan')
        ->assertJsonPath('data.user_id', $studentUser->id)
        ->assertJsonPath('data.name', 'Pemain Baru');

    $this->assertDatabaseHas('students', [
        'tenant_id' => $tenant->id,
        'batch_id' => $batch->id,
        'user_id' => $studentUser->id,
        'name' => 'Pemain Baru',
    ]);
});

it('rejects student creation by a coach', function (): void {
    $tenant = Tenant::factory()->create();
    $coach = User::factory()->pelatih()->create(['tenant_id' => $tenant->id]);
    $batch = Batch::factory()->create(['tenant_id' => $tenant->id]);

    Sanctum::actingAs($coach);

    $this->postJson('/api/v1/students', [
        'batch_id' => $batch->id,
        'name' => 'Tidak Boleh',
        'birthdate' => '2016-05-10',
        'gender' => 'L',
        'join_date' => '2026-08-19',
    ])
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_ROLE');
});

it('rejects an invalid student payload', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/students', [
        'name' => '',
        'birthdate' => 'not-a-date',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'VALIDATION_ERROR')
        ->assertJsonPath('errors.batch_id.0', 'Batch siswa wajib dipilih');
});

it('allows a parent to view only their own child', function (): void {
    $tenant = Tenant::factory()->create();
    $parent = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::OrangTua,
    ]);
    $child = createStudentForTenant($tenant, 'Anak Sendiri');
    $otherStudent = createStudentForTenant($tenant, 'Anak Orang Lain');
    ParentStudent::factory()->create([
        'user_id' => $parent->id,
        'student_id' => $child->id,
    ]);

    Sanctum::actingAs($parent);

    $this->getJson('/api/v1/students/' . $child->id)
        ->assertSuccessful()
        ->assertJsonPath('data.name', 'Anak Sendiri');

    $this->getJson('/api/v1/students/' . $otherStudent->id)
        ->assertNotFound()
        ->assertJsonPath('error_code', 'RESOURCE_NOT_FOUND');
});

it('updates a student for an admin', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    $student = createStudentForTenant($tenant);

    Sanctum::actingAs($admin);

    $this->putJson('/api/v1/students/' . $student->id, [
        'name' => 'Nama Diperbarui',
        'status' => 'inactive',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.name', 'Nama Diperbarui')
        ->assertJsonPath('data.status', 'inactive');

    $this->assertDatabaseHas('students', [
        'id' => $student->id,
        'name' => 'Nama Diperbarui',
        'status' => 'inactive',
    ]);
});

it('soft deletes a student for an admin', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    $student = createStudentForTenant($tenant);

    Sanctum::actingAs($admin);

    $this->deleteJson('/api/v1/students/' . $student->id)
        ->assertNoContent();

    $this->assertSoftDeleted($student);
});

it('requires authentication for student endpoints', function (): void {
    $this->getJson('/api/v1/students')
        ->assertUnauthorized()
        ->assertJsonPath('error_code', 'UNAUTHENTICATED');
});
