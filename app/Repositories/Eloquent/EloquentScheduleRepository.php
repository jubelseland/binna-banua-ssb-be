<?php

namespace App\Repositories\Eloquent;

use App\Enums\UserRole;
use App\Models\Coach;
use App\Models\Schedule;
use App\Models\User;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentScheduleRepository implements ScheduleRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Schedule>
     */
    public function paginateForUser(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        [$column, $direction] = $this->parseSort($sort);

        /** @var LengthAwarePaginator<int, Schedule> $paginator */
        $paginator = $this->accessibleQuery($user)
            ->with(['batch:id,tenant_id,name,age_category', 'coach:id,name'])
            ->when(isset($filters['batch_id']), fn (Builder $query): Builder => $query->where('batch_id', $filters['batch_id']))
            ->when(isset($filters['session_date']), fn (Builder $query): Builder => $query->whereDate('session_date', $filters['session_date']))
            ->when(isset($filters['date_from']), fn (Builder $query): Builder => $query->whereDate('session_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn (Builder $query): Builder => $query->whereDate('session_date', '<=', $filters['date_to']))
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return $paginator;
    }

    public function findAccessibleById(User $user, string $id): ?Schedule
    {
        $schedule = $this->accessibleQuery($user)
            ->with(['batch:id,tenant_id,name,age_category', 'coach:id,name'])
            ->whereKey($id)
            ->first();

        return $schedule instanceof Schedule ? $schedule : null;
    }

    public function findCoachForUser(User $user): ?Coach
    {
        return Coach::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->getKey())
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Schedule
    {
        return Schedule::query()->create($attributes)->load(['batch:id,tenant_id,name,age_category', 'coach:id,name']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Schedule $schedule, array $attributes): Schedule
    {
        $schedule->update($attributes);

        return $schedule->refresh()->load(['batch:id,tenant_id,name,age_category', 'coach:id,name']);
    }

    /**
     * @return Builder<Schedule>
     */
    private function accessibleQuery(User $user): Builder
    {
        $query = Schedule::query()
            ->whereHas('batch', fn (Builder $batchQuery): Builder => $batchQuery->where('tenant_id', $user->tenant_id));

        if ($user->role !== UserRole::Pelatih) {
            return $query;
        }

        $coachId = $this->findCoachForUser($user)?->getKey();

        if ($coachId === null) {
            return $query->whereKey('00000000-0000-0000-0000-000000000000');
        }

        return $query->where(function (Builder $scheduleQuery) use ($coachId): void {
            $scheduleQuery
                ->where('coach_id', $coachId)
                ->orWhereHas('batch', fn (Builder $batchQuery): Builder => $batchQuery->where('coach_id', $coachId));
        });
    }

    /**
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    private function parseSort(string $sort): array
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['session_date', 'start_time', 'created_at'], true)) {
            $column = 'session_date';
            $direction = 'desc';
        }

        return [$column, $direction];
    }
}
