<?php

namespace App\Repositories\Eloquent;

use App\Models\ScheduleException;
use App\Models\User;
use App\Repositories\Contracts\ScheduleExceptionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentScheduleExceptionRepository implements ScheduleExceptionRepositoryInterface
{
    /** @return LengthAwarePaginator<int, ScheduleException> */
    public function paginateForTenant(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        $query = ScheduleException::query()
            ->where('schedule_exceptions.tenant_id', $user->tenant_id)
            ->with(['template', 'session', 'squad', 'coachProfile.employee']);

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['squad_id'])) {
            $query->where('squad_id', $filters['squad_id']);
        }

        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['applies_on', 'created_at'], true)) {
            $column = 'applies_on';
            $direction = 'desc';
        }

        return $query->orderBy($column, $direction)->paginate($perPage)->withQueryString();
    }

    public function findByTenant(User $user, string $id): ?ScheduleException
    {
        return ScheduleException::query()
            ->where('schedule_exceptions.tenant_id', $user->tenant_id)
            ->whereKey($id)
            ->with(['template', 'session', 'squad', 'coachProfile.employee'])
            ->first();
    }

    public function hasCancel(string $templateId, string $date): bool
    {
        return ScheduleException::query()
            ->withoutGlobalScopes()
            ->where('schedule_template_id', $templateId)
            ->whereDate('applies_on', $date)
            ->where('type', ScheduleException::TYPE_CANCEL)
            ->exists();
    }

    public function create(array $attributes): ScheduleException
    {
        return ScheduleException::query()->create($attributes)->load(['template', 'session', 'squad', 'coachProfile.employee']);
    }

    public function update(ScheduleException $exception, array $attributes): ScheduleException
    {
        $exception->update($attributes);

        return $exception->refresh()->load(['template', 'session', 'squad', 'coachProfile.employee']);
    }
}
