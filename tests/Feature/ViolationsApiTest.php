<?php

use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Coach;
use App\Models\ParentStudent;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Violation;
use App\Notifications\ViolationRecordedNotification;
use Laravel\Sanctum\Sanctum;

function violationFixture(Tenant $tenant): array
{
    $coachUser = User::factory()->pelatih()->create(['tenant_id' => $tenant->id]);
    $coach = Coach::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $coachUser->id,
    ]);
    $batch = Batch::factory()->create([
        'tenant_id' => $tenant->id,
        'coach_id' => $coach->id,
    ]);
    $student = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'batch_id' => $batch->id,
    ]);

    return [$coachUser, $coach, $batch, $student];
}

it('records a bullying violation and notifies both students parents', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    [, $coach, $batch, $actor] = violationFixture($tenant);
    $victim = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'batch_id' => $batch->id,
    ]);
    $actorParent = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::OrangTua,
    ]);
    $victimParent = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::OrangTua,
    ]);
    ParentStudent::factory()->create(['user_id' => $actorParent->id, 'student_id' => $actor->id]);
    ParentStudent::factory()->create(['user_id' => $victimParent->id, 'student_id' => $victim->id]);

    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/violations', [
        'student_id' => $actor->id,
        'victim_student_id' => $victim->id,
        'category' => 'bullying',
        'severity' => 'sedang',
        'incident_date' => '2026-08-25',
        'description' => 'Insiden ejekan verbal saat latihan sore',
        'action_taken' => 'Pemanggilan orang tua dan pendampingan korban',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('message', 'Pelanggaran berhasil dicatat')
        ->assertJsonPath('data.status', 'dalam_proses')
        ->assertJsonPath('data.student_id', $actor->id)
        ->assertJsonPath('data.victim_student_id', $victim->id);

    $violation = Violation::query()->firstOrFail();
    expect($actorParent->fresh()->notifications)->toHaveCount(1)
        ->and($victimParent->fresh()->notifications)->toHaveCount(1);
    expect($violation->reported_by)->toBe($admin->id)
        ->and($violation->visibility)->toBe('private')
        ->and($coach->tenant_id)->toBe($tenant->id);
});

it('scopes parent history and hides the other students identity', function (): void {
    $tenant = Tenant::factory()->create();
    [, $coach, $batch, $actor] = violationFixture($tenant);
    $victim = Student::factory()->create(['tenant_id' => $tenant->id, 'batch_id' => $batch->id]);
    $parent = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::OrangTua,
    ]);
    ParentStudent::factory()->create(['user_id' => $parent->id, 'student_id' => $victim->id]);
    $violation = Violation::factory()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $actor->id,
        'victim_student_id' => $victim->id,
        'reported_by' => $coach->user_id,
        'category' => 'bullying',
    ]);

    Sanctum::actingAs($parent);

    $this->getJson('/api/v1/violations')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonMissingPath('data.0.student_id')
        ->assertJsonMissingPath('data.0.student')
        ->assertJsonPath('data.0.victim_student_id', $victim->id)
        ->assertJsonPath('data.0.victim_student.id', $victim->id);

    expect($violation->visibility)->toBe('private');
});

it('does not expose violations to students and limits coach creation to related groups', function (): void {
    $tenant = Tenant::factory()->create();
    [$coachUser, , $batch, $student] = violationFixture($tenant);
    $otherStudent = Student::factory()->create(['tenant_id' => $tenant->id]);

    Sanctum::actingAs($coachUser);

    $this->postJson('/api/v1/violations', [
        'student_id' => $student->id,
        'category' => 'indisipliner',
        'severity' => 'ringan',
        'incident_date' => '2026-08-25',
        'description' => 'Terlambat mengikuti latihan',
    ])->assertCreated();

    $this->postJson('/api/v1/violations', [
        'student_id' => $otherStudent->id,
        'category' => 'indisipliner',
        'severity' => 'ringan',
        'incident_date' => '2026-08-25',
        'description' => 'Tidak terkait kelompok pelatih',
    ])->assertForbidden();

    $studentUser = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::Siswa,
    ]);
    $student->update(['user_id' => $studentUser->id]);
    Sanctum::actingAs($studentUser);

    $this->getJson('/api/v1/violations')
        ->assertForbidden()
        ->assertJsonPath('error_code', 'FORBIDDEN_ROLE');
});

it('allows only admin to update follow-up status', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    [$coachUser, $coach, , $student] = violationFixture($tenant);
    $violation = Violation::factory()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
        'reported_by' => $coach->user_id,
    ]);

    Sanctum::actingAs($coachUser);
    $this->putJson('/api/v1/violations/' . $violation->id, [
        'status' => 'selesai',
    ])->assertForbidden();

    Sanctum::actingAs($admin);
    $this->putJson('/api/v1/violations/' . $violation->id, [
        'status' => 'selesai',
        'action_taken' => 'Teguran tertulis dan pemanggilan orang tua',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.status', 'selesai')
        ->assertJsonPath('data.action_taken', 'Teguran tertulis dan pemanggilan orang tua');
});

it('validates bullying participants and severity', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    [, , $batch, $student] = violationFixture($tenant);
    $victim = Student::factory()->create(['tenant_id' => $tenant->id, 'batch_id' => $batch->id]);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/violations', [
        'student_id' => $student->id,
        'category' => 'bullying',
        'severity' => 'parah',
        'incident_date' => '2026-08-25',
        'description' => 'Data tidak lengkap',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'VALIDATION_ERROR')
        ->assertJsonPath('errors.victim_student_id.0', 'Kasus bullying wajib mencatat pelaku dan korban')
        ->assertJsonPath('errors.severity.0', 'Tingkat keparahan tidak valid');

    $this->postJson('/api/v1/violations', [
        'student_id' => $student->id,
        'victim_student_id' => $victim->id,
        'category' => 'indisipliner',
        'severity' => 'ringan',
        'incident_date' => '2026-08-25',
        'description' => 'Korban tidak sesuai kategori',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.victim_student_id.0', 'Korban hanya dapat diisi untuk kategori bullying');
});

it('lists and marks only own notifications as read', function (): void {
    $tenant = Tenant::factory()->create();
    $parent = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::OrangTua,
    ]);
    $otherParent = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::OrangTua,
    ]);
    $parent->notify(new ViolationRecordedNotification(
        Violation::factory()->create(['tenant_id' => $tenant->id]),
    ));
    $otherParent->notify(new ViolationRecordedNotification(
        Violation::factory()->create(['tenant_id' => $tenant->id]),
    ));

    Sanctum::actingAs($parent);

    $response = $this->getJson('/api/v1/notifications')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1);
    $notificationId = $response->json('data.0.id');

    $this->patchJson('/api/v1/notifications/' . $notificationId . '/read')
        ->assertSuccessful();

    expect($parent->fresh()->notifications->first()->read_at)->not->toBeNull();
    $this->patchJson('/api/v1/notifications/' . $otherParent->notifications->first()->id . '/read')
        ->assertNotFound();
});
