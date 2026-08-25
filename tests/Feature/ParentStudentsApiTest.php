<?php

use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\ParentStudent;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

function parentStudentFixtures(): array
{
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $parent = User::factory()->recycle($admin->tenant)->create([
        'role' => UserRole::OrangTua,
        'email' => 'parent@example.com',
    ]);
    $secondParent = User::factory()->recycle($admin->tenant)->create([
        'role' => UserRole::OrangTua,
        'email' => 'parent-two@example.com',
    ]);
    $studentUser = User::factory()->recycle($admin->tenant)->create([
        'role' => UserRole::Siswa,
        'email' => 'student@example.com',
        'password' => Hash::make('password-lama'),
    ]);
    $batch = Batch::factory()->recycle($admin->tenant)->create();
    $student = Student::factory()->recycle($admin->tenant)->create([
        'batch_id' => $batch->id,
        'user_id' => $studentUser->id,
    ]);

    return compact('admin', 'parent', 'secondParent', 'student', 'studentUser');
}

it('allows an admin to manage parent student links and maintains one primary contact', function (): void {
    ['admin' => $admin, 'parent' => $parent, 'secondParent' => $secondParent, 'student' => $student] = parentStudentFixtures();
    Sanctum::actingAs($admin);

    $firstResponse = $this->postJson('/api/v1/parent-students', [
        'user_id' => $parent->id,
        'student_id' => $student->id,
        'relation' => 'ibu',
        'is_primary_contact' => true,
    ]);

    $firstResponse->assertCreated()
        ->assertJsonPath('data.is_primary_contact', true);
    $firstLinkId = $firstResponse->json('data.id');

    $secondResponse = $this->postJson('/api/v1/parent-students', [
        'user_id' => $secondParent->id,
        'student_id' => $student->id,
        'relation' => 'wali',
        'is_primary_contact' => false,
    ]);

    $secondResponse->assertCreated()
        ->assertJsonPath('data.is_primary_contact', false);
    $secondLinkId = $secondResponse->json('data.id');

    $this->putJson('/api/v1/parent-students/' . $secondLinkId, [
        'relation' => 'ayah',
        'is_primary_contact' => true,
    ])->assertOk()->assertJsonPath('data.is_primary_contact', true);

    expect(ParentStudent::withoutGlobalScopes()->whereKey($firstLinkId)->value('is_primary_contact'))->toBeFalse();

    $this->getJson('/api/v1/parent-students?student_id=' . $student->id)
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->deleteJson('/api/v1/parent-students/' . $secondLinkId)->assertNoContent();

    expect(ParentStudent::withoutGlobalScopes()->whereKey($firstLinkId)->value('is_primary_contact'))->toBeTrue();
});

it('sends student credentials to the primary parent', function (): void {
    ['admin' => $admin, 'parent' => $parent, 'student' => $student, 'studentUser' => $studentUser] = parentStudentFixtures();
    Sanctum::actingAs($admin);

    $link = ParentStudent::factory()->create([
        'user_id' => $parent->id,
        'student_id' => $student->id,
        'is_primary_contact' => true,
    ]);

    $response = $this->postJson('/api/v1/parent-students/' . $link->id . '/send-credentials')
        ->assertOk()
        ->assertJsonPath('message', 'Kredensial akun siswa dibuat untuk penggunaan lokal')
        ->assertJsonPath('data.credentials.login', $studentUser->email);

    $temporaryPassword = $response->json('data.credentials.temporary_password');

    expect($temporaryPassword)->toBeString()->not->toBeEmpty()
        ->and(Hash::check($temporaryPassword, $studentUser->fresh()->password))->toBeTrue();
});

it('rejects duplicate links, non-admin access, and cross-tenant references', function (): void {
    ['admin' => $admin, 'parent' => $parent, 'student' => $student] = parentStudentFixtures();
    Sanctum::actingAs($admin);

    ParentStudent::factory()->create([
        'user_id' => $parent->id,
        'student_id' => $student->id,
    ]);

    $this->postJson('/api/v1/parent-students', [
        'user_id' => $parent->id,
        'student_id' => $student->id,
        'relation' => 'ayah',
    ])->assertStatus(422);

    $otherAdmin = User::factory()->create(['role' => UserRole::Admin]);
    Sanctum::actingAs($otherAdmin);

    $this->getJson('/api/v1/parent-students')->assertOk()->assertJsonCount(0, 'data');
    $this->postJson('/api/v1/parent-students', [
        'user_id' => $parent->id,
        'student_id' => $student->id,
        'relation' => 'ayah',
    ])->assertStatus(422);

    $nonAdmin = User::factory()->recycle($admin->tenant)->create(['role' => UserRole::OrangTua]);
    Sanctum::actingAs($nonAdmin);

    $this->getJson('/api/v1/parent-students')->assertForbidden();
});

it('validates the parent role and relation values', function (): void {
    ['admin' => $admin, 'student' => $student] = parentStudentFixtures();
    $coach = User::factory()->recycle($admin->tenant)->create(['role' => UserRole::Pelatih]);
    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/parent-students', [
        'user_id' => $coach->id,
        'student_id' => $student->id,
        'relation' => 'kakak',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['user_id', 'relation']);
});
