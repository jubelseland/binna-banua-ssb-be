<?php

namespace App\Repositories\Eloquent;

use App\Models\Tournament;
use App\Models\TournamentParticipant;
use App\Models\User;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipantRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class EloquentTournamentParticipantRepository implements TournamentParticipantRepositoryInterface
{
    public function __construct(private ScheduleRepositoryInterface $schedules) {}

    public function findByTournamentStudent(Tournament $tournament, string $studentId): ?TournamentParticipant
    {
        $participant = TournamentParticipant::query()
            ->where('tournament_id', $tournament->getKey())
            ->where('student_id', $studentId)
            ->with('student:id,tenant_id,name')
            ->first();

        return $participant instanceof TournamentParticipant ? $participant : null;
    }

    /** @param array<string, mixed> $attributes */
    public function create(Tournament $tournament, array $attributes): TournamentParticipant
    {
        return $tournament->participants()->create($attributes)->load('student:id,tenant_id,name');
    }

    public function hasCoachRelation(User $user, Tournament $tournament, string $studentId): bool
    {
        $coachId = $this->schedules->findCoachForUser($user)?->getKey();

        if ($coachId === null) {
            return false;
        }

        return TournamentParticipant::query()
            ->where('tournament_id', $tournament->getKey())
            ->where('student_id', $studentId)
            ->whereHas('student.batch', fn (Builder $query): Builder => $query->where('coach_id', $coachId))
            ->exists();
    }
}
