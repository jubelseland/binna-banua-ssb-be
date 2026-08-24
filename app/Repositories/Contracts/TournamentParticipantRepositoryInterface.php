<?php

namespace App\Repositories\Contracts;

use App\Models\Tournament;
use App\Models\TournamentParticipant;
use App\Models\User;

interface TournamentParticipantRepositoryInterface
{
    public function findByTournamentStudent(Tournament $tournament, string $studentId): ?TournamentParticipant;

    /** @param array<string, mixed> $attributes */
    public function create(Tournament $tournament, array $attributes): TournamentParticipant;

    public function hasCoachRelation(User $user, Tournament $tournament, string $studentId): bool;
}
