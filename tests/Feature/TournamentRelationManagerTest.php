<?php

use App\Filament\App\Resources\Tournaments\Pages\EditTournament;
use App\Filament\App\Resources\Tournaments\RelationManagers\ParticipantsRelationManager;
use App\Filament\App\Resources\Tournaments\RelationManagers\ResultsRelationManager;
use App\Models\Student;
use App\Models\Tournament;
use App\Models\TournamentParticipant;
use App\Models\TournamentResult;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    Filament::setCurrentPanel('ssb');
    Filament::setTenant($this->user->tenant);
    Filament::bootCurrentPanel();
});

it('can render tournament participant and result relation managers', function (): void {
    $tournament = Tournament::factory()->create(['tenant_id' => $this->user->tenant_id]);

    Livewire::test(ParticipantsRelationManager::class, [
        'ownerRecord' => $tournament,
        'pageClass' => EditTournament::class,
    ])->assertOk();

    Livewire::test(ResultsRelationManager::class, [
        'ownerRecord' => $tournament,
        'pageClass' => EditTournament::class,
    ])->assertOk();
});

it('can assign a student and team to a tournament', function (): void {
    $tournament = Tournament::factory()->create(['tenant_id' => $this->user->tenant_id]);
    $student = Student::factory()->create(['tenant_id' => $this->user->tenant_id]);

    Livewire::test(ParticipantsRelationManager::class, [
        'ownerRecord' => $tournament,
        'pageClass' => EditTournament::class,
    ])
        ->callAction(TestAction::make('create')->table(), [
            'student_id' => $student->id,
            'team_name' => 'Garuda U-12',
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    expect(TournamentParticipant::query()->where([
        'tournament_id' => $tournament->id,
        'student_id' => $student->id,
        'team_name' => 'Garuda U-12',
    ])->exists())->toBeTrue();
});

it('can record and list a tournament result for a participant', function (): void {
    Notification::fake();

    $tournament = Tournament::factory()->create(['tenant_id' => $this->user->tenant_id]);
    $student = Student::factory()->create(['tenant_id' => $this->user->tenant_id]);
    $participant = TournamentParticipant::factory()->create([
        'tournament_id' => $tournament->id,
        'student_id' => $student->id,
    ]);

    Livewire::test(ResultsRelationManager::class, [
        'ownerRecord' => $tournament,
        'pageClass' => EditTournament::class,
    ])
        ->callAction(TestAction::make('create')->table(), [
            'student_id' => $participant->student_id,
            'match_date' => '2026-09-02',
            'opponent' => 'SSB Lawan',
            'result' => 'menang',
            'ranking' => null,
            'notes' => 'Menang 2-1',
        ])
        ->assertNotified()
        ->assertHasNoFormErrors();

    $result = TournamentResult::query()->where([
        'tournament_id' => $tournament->id,
        'student_id' => $student->id,
        'result' => 'menang',
    ])->firstOrFail();

    Livewire::test(ResultsRelationManager::class, [
        'ownerRecord' => $tournament,
        'pageClass' => EditTournament::class,
    ])->assertCanSeeTableRecords([$result]);
});
