<?php

use App\Enums\UserRole;
use App\Models\Coach;
use App\Models\ParentStudent;
use App\Models\SkillAssessment;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function skillAssessmentFixture(Tenant $tenant): array
{
    $coachUser = User::factory()->pelatih()->create(['tenant_id' => $tenant->id]);
    $coach = Coach::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $coachUser->id,
    ]);
    $student = Student::factory()->create(['tenant_id' => $tenant->id]);

    return [$coachUser, $coach, $student];
}

it('allows admin to create and list skill assessments in the tenant', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    [, $coach, $student] = skillAssessmentFixture($tenant);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/skill-assessments', [
        'student_id' => $student->id,
        'coach_id' => $coach->id,
        'assessment_date' => '2026-08-25',
        'category' => 'teknik',
        'score' => 85,
        'notes' => 'Kontrol bola semakin baik',
    ])
        ->assertCreated()
        ->assertJsonPath('message', 'Penilaian skill berhasil dibuat')
        ->assertJsonPath('data.student_id', $student->id)
        ->assertJsonPath('data.score', 85);

    $this->getJson('/api/v1/skill-assessments?category=teknik')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.category', 'teknik');
});

it('forces coach ownership and limits coach updates to own assessments', function (): void {
    $tenant = Tenant::factory()->create();
    [$coachUser, $coach, $student] = skillAssessmentFixture($tenant);
    [, $otherCoach, $otherStudent] = skillAssessmentFixture($tenant);
    $assessment = SkillAssessment::factory()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
        'coach_id' => $coach->id,
        'assessment_date' => '2026-08-20',
        'category' => 'fisik',
        'score' => 60,
    ]);
    $otherAssessment = SkillAssessment::factory()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $otherStudent->id,
        'coach_id' => $otherCoach->id,
    ]);

    Sanctum::actingAs($coachUser);

    $this->postJson('/api/v1/skill-assessments', [
        'student_id' => $student->id,
        'coach_id' => $otherCoach->id,
        'assessment_date' => '2026-08-25',
        'category' => 'taktik',
        'score' => 70,
    ])->assertCreated()->assertJsonPath('data.coach_id', $coach->id);

    $this->putJson('/api/v1/skill-assessments/' . $assessment->id, [
        'score' => 78,
    ])->assertSuccessful()->assertJsonPath('data.score', 78);

    $this->putJson('/api/v1/skill-assessments/' . $otherAssessment->id, [
        'score' => 99,
    ])->assertNotFound();
});

it('exposes skill history only to the student or linked parent', function (): void {
    $tenant = Tenant::factory()->create();
    [$coachUser, $coach, $student] = skillAssessmentFixture($tenant);
    $studentUser = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::Siswa,
    ]);
    $student->update(['user_id' => $studentUser->id]);
    $parent = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::OrangTua,
    ]);
    ParentStudent::factory()->create([
        'user_id' => $parent->id,
        'student_id' => $student->id,
    ]);
    SkillAssessment::factory()->create([
        'tenant_id' => $tenant->id,
        'student_id' => $student->id,
        'coach_id' => $coach->id,
        'assessment_date' => '2026-08-25',
        'category' => 'mental',
        'score' => 90,
    ]);

    Sanctum::actingAs($parent);

    $this->getJson('/api/v1/students/' . $student->id . '/skill-assessments')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.category', 'mental');

    Sanctum::actingAs($studentUser);

    $this->getJson('/api/v1/students/' . $student->id . '/skill-assessments')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1);

    Sanctum::actingAs($coachUser);

    $this->getJson('/api/v1/students/' . $student->id . '/skill-assessments')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1);
});

it('validates the skill score and category', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    [, $coach, $student] = skillAssessmentFixture($tenant);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/skill-assessments', [
        'student_id' => $student->id,
        'coach_id' => $coach->id,
        'assessment_date' => '2026-08-25',
        'category' => 'kecepatan',
        'score' => 101,
    ])
        ->assertUnprocessable()
        ->assertJsonPath('error_code', 'VALIDATION_ERROR')
        ->assertJsonPath('errors.category.0', 'Kategori skill tidak valid')
        ->assertJsonPath('errors.score.0', 'Nilai skill maksimal 100');
});
