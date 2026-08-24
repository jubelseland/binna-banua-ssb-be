<?php

namespace App\Repositories\Eloquent;

use App\Enums\UserRole;
use App\Models\Tournament;
use App\Models\User;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentTournamentRepository implements TournamentRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Tournament>
     */
    public function paginateForAdmin(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        [$column, $direction] = $this->parseSort($sort);

        return Tournament::query()
            ->where('tenant_id', $user->tenant_id)
            ->with(['parentTournament:id,tenant_id,name', 'participants.student:id,tenant_id,name'])
            ->when(isset($filters['status']), fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when(isset($filters['age_category']), fn (Builder $query): Builder => $query->where('age_category', $filters['age_category']))
            ->when(isset($filters['date_from']), fn (Builder $query): Builder => $query->whereDate('start_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn (Builder $query): Builder => $query->whereDate('start_date', '<=', $filters['date_to']))
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForAdmin(User $user, string $id): ?Tournament
    {
        $tournament = Tournament::query()
            ->where('tenant_id', $user->tenant_id)
            ->with(['parentTournament:id,tenant_id,name', 'participants.student:id,tenant_id,name'])
            ->whereKey($id)
            ->first();

        return $tournament instanceof Tournament ? $tournament : null;
    }

    public function findForResults(User $user, string $id): ?Tournament
    {
        $query = Tournament::query()->where('tenant_id', $user->tenant_id)->whereKey($id);

        if ($user->role === UserRole::OrangTua) {
            $query->whereHas('participants.student.parents', fn (Builder $parentQuery): Builder => $parentQuery->whereKey($user->getKey()));
        }

        if ($user->role === UserRole::Siswa) {
            $query->whereHas('participants.student', fn (Builder $studentQuery): Builder => $studentQuery->where('user_id', $user->getKey()));
        }

        return $query->first();
    }

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): Tournament
    {
        return Tournament::query()
            ->create($attributes)
            ->load(['parentTournament:id,tenant_id,name', 'participants.student:id,tenant_id,name']);
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    private function parseSort(string $sort): array
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['start_date', 'name', 'status', 'created_at'], true)) {
            $column = 'start_date';
            $direction = 'desc';
        }

        return [$column, $direction];
    }
}
