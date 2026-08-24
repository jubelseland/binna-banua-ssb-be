<?php

use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Coach;
use App\Models\ParentStudent;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\Tournament;
use App\Models\TournamentParticipant;
use App\Models\TournamentResult;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function tournamentFixture(Tenant $tenant): array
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
    $studentUser = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::Siswa,
    ]);
    $student = Student::factory()->create([
        'tenant_id' => $tenant->id,
        'batch_id' => $batch->id,
        'user_id' => $studentUser->id,
    ]);

    return [$coachUser, $coach, $batch, $student, $studentUser];
}

it('allows admin to create a tournament and assign a student', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    [, , , $student] = tournamentFixture($tenant);

    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/tournaments', [
        'name' => 'Liga Internal U-12',
        'location' => 'Stadion Utama',
        'age_category' => 'U-12',
        'start_date' => '2026-09-01',
        'end_date' => '2026-09-03',
        'external_source' => 'Internal',
    ])
        ->assertCreated()
        ->assertJsonPath('message', 'Turnamen berhasil dibuat')
        ->assertJsonPath('data.status', 'upcoming');

    $tournamentId = $response->json('data.id');

    $this->postJson('/api/v1/tournaments/' . $tournamentId . '/participants', [
        'student_id' => $student->id,
        'team_name' => 'SSB Garuda U-12',
    ])
        ->assertCreated()
        ->assertJsonPath('data.student_id', $student->id)
        ->assertJsonPath('data.team_name', 'SSB Garuda U-12');

    $this->getJson('/api/v1/tournaments')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.name', 'Liga Internal U-12');

    expect(TournamentParticipant::query()->where('tournament_id', $tournamentId)->count())->toBe(1);
});

it('allows a related coach to record results and notifies parent and student', function (): void {
    $tenant = Tenant::factory()->create();
    [$coachUser, , $batch, $student, $studentUser] = tournamentFixture($tenant);
    $parent = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::OrangTua,
    ]);
    ParentStudent::factory()->create(['user_id' => $parent->id, 'student_id' => $student->id]);
    $tournament = Tournament::factory()->create(['tenant_id' => $tenant->id, 'status' => 'completed']);
    TournamentParticipant::factory()->create([
        'tournament_id' => $tournament->id,
        'student_id' => $student->id,
    ]);

    Sanctum::actingAs($coachUser);

    $this->postJson('/api/v1/tournaments/' . $tournament->id . '/results', [
        'student_id' => $student->id,
        'match_date' => '2026-09-02',
        'opponent' => 'SSB Elang',
        'result' => 'menang',
        'ranking' => 'Juara 1',
        'notes' => 'Performa konsisten sepanjang pertandingan',
    ])
        ->assertCreated()
        ->assertJsonPath('message', 'Hasil turnamen berhasil dicatat')
        ->assertJsonPath('data.result', 'menang');

    expect($parent->fresh()->notifications)->toHaveCount(1)
        ->and($studentUser->fresh()->notifications)->toHaveCount(1)
        ->and($batch->coach_id)->not->toBeNull();
});

it('scopes tournament history for parent and student', function (): void {
    $tenant = Tenant::factory()->create();
    [, $coach, $batch, $student, $studentUser] = tournamentFixture($tenant);
    $otherStudent = Student::factory()->create(['tenant_id' => $tenant->id, 'batch_id' => $batch->id]);
    $parent = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::OrangTua,
    ]);
    ParentStudent::factory()->create(['user_id' => $parent->id, 'student_id' => $student->id]);
    $tournament = Tournament::factory()->create(['tenant_id' => $tenant->id]);
    TournamentParticipant::factory()->create(['tournament_id' => $tournament->id, 'student_id' => $student->id]);
    TournamentParticipant::factory()->create(['tournament_id' => $tournament->id, 'student_id' => $otherStudent->id]);
    TournamentResult::factory()->create([
        'tournament_id' => $tournament->id,
        'student_id' => $student->id,
        'result' => 'seri',
    ]);
    TournamentResult::factory()->create([
        'tournament_id' => $tournament->id,
        'student_id' => $otherStudent->id,
        'result' => 'kalah',
    ]);

    Sanctum::actingAs($parent);

    $this->getJson('/api/v1/tournaments/' . $tournament->id . '/results')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.student_id', $student->id);

    $this->getJson('/api/v1/students/' . $student->id . '/tournament-results')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.result', 'seri');

    Sanctum::actingAs($studentUser);

    $this->getJson('/api/v1/students/' . $student->id . '/tournament-results')
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1);

    expect($coach->tenant_id)->toBe($tenant->id);
});

it('prevents duplicate assignments, unrelated coach results, and non-admin management', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    [$coachUser, , , $student] = tournamentFixture($tenant);
    $tournament = Tournament::factory()->create(['tenant_id' => $tenant->id]);
    TournamentParticipant::factory()->create(['tournament_id' => $tournament->id, 'student_id' => $student->id]);
    $otherStudent = Student::factory()->create(['tenant_id' => $tenant->id]);

    Sanctum::actingAs($admin);
    $this->postJson('/api/v1/tournaments/' . $tournament->id . '/participants', [
        'student_id' => $student->id,
    ])->assertStatus(409);

    Sanctum::actingAs($coachUser);
    $this->postJson('/api/v1/tournaments/' . $tournament->id . '/results', [
        'student_id' => $otherStudent->id,
        'result' => 'kalah',
    ])->assertNotFound();

    $this->postJson('/api/v1/tournaments', [
        'name' => 'Tidak boleh',
        'start_date' => '2026-09-01',
    ])->assertForbidden();
});

it('validates tournament dates and result summary', function (): void {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id]);
    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/tournaments', [
        'name' => 'Turnamen Invalid',
        'start_date' => '2026-09-03',
        'end_date' => '2026-09-01',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.end_date.0', 'Tanggal selesai harus setelah atau sama dengan tanggal mulai');

    [, , , $student] = tournamentFixture($tenant);
    $tournament = Tournament::factory()->create(['tenant_id' => $tenant->id]);
    TournamentParticipant::factory()->create(['tournament_id' => $tournament->id, 'student_id' => $student->id]);

    $this->postJson('/api/v1/tournaments/' . $tournament->id . '/results', [
        'student_id' => $student->id,
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.result.0', 'Hasil menang/kalah/seri atau peringkat wajib diisi');
});
