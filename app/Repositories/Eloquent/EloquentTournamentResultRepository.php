<?php

namespace App\Repositories\Eloquent;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\Tournament;
use App\Models\TournamentResult;
use App\Models\User;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\TournamentResultRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentTournamentResultRepository implements TournamentResultRepositoryInterface
{
    public function __construct(private ScheduleRepositoryInterface $schedules) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, TournamentResult>
     */
    public function paginateForTournament(User $user, Tournament $tournament, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        [$column, $direction] = $this->parseSort($sort);
        $query = TournamentResult::query()
            ->where('tournament_id', $tournament->getKey())
            ->with(['tournament:id,tenant_id,name', 'student:id,tenant_id,name']);

        $this->applyRoleScope($query, $user);

        return $query
            ->when(isset($filters['student_id']), fn (Builder $resultQuery): Builder => $resultQuery->where('student_id', $filters['student_id']))
            ->when(isset($filters['result']), fn (Builder $resultQuery): Builder => $resultQuery->where('result', $filters['result']))
            ->when(isset($filters['date_from']), fn (Builder $resultQuery): Builder => $resultQuery->whereDate('match_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn (Builder $resultQuery): Builder => $resultQuery->whereDate('match_date', '<=', $filters['date_to']))
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, TournamentResult>
     */
    public function paginateForStudent(User $user, Student $student, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        [$column, $direction] = $this->parseSort($sort);
        $query = TournamentResult::query()
            ->where('student_id', $student->getKey())
            ->whereHas('tournament', fn (Builder $tournamentQuery): Builder => $tournamentQuery->where('tenant_id', $user->tenant_id))
            ->with(['tournament:id,tenant_id,name', 'student:id,tenant_id,name']);

        return $query
            ->when(isset($filters['result']), fn (Builder $resultQuery): Builder => $resultQuery->where('result', $filters['result']))
            ->when(isset($filters['date_from']), fn (Builder $resultQuery): Builder => $resultQuery->whereDate('match_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn (Builder $resultQuery): Builder => $resultQuery->whereDate('match_date', '<=', $filters['date_to']))
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @param array<string, mixed> $attributes */
    public function create(Tournament $tournament, array $attributes): TournamentResult
    {
        return $tournament->results()->create($attributes)->load([
            'tournament:id,tenant_id,name',
            'student:id,tenant_id,user_id,name',
            'student.parents:id,name,role',
            'student.user:id,tenant_id,name,role',
        ]);
    }

    /** @param Builder<TournamentResult> $query */
    private function applyRoleScope(Builder $query, User $user): void
    {
        if ($user->role === UserRole::Admin) {
            return;
        }

        if ($user->role === UserRole::OrangTua) {
            $query->whereHas('student.parents', fn (Builder $parentQuery): Builder => $parentQuery->whereKey($user->getKey()));

            return;
        }

        if ($user->role === UserRole::Siswa) {
            $query->whereHas('student', fn (Builder $studentQuery): Builder => $studentQuery->where('user_id', $user->getKey()));

            return;
        }

        $coachId = $this->schedules->findCoachForUser($user)?->getKey();

        if ($coachId === null) {
            $query->whereKey('00000000-0000-0000-0000-000000000000');

            return;
        }

        $query->whereHas('student.batch', fn (Builder $batchQuery): Builder => $batchQuery->where('coach_id', $coachId));
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    private function parseSort(string $sort): array
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['match_date', 'result', 'ranking', 'created_at'], true)) {
            $column = 'match_date';
            $direction = 'desc';
        }

        return [$column, $direction];
    }
}
