<?php

namespace App\Repositories\Eloquent;

use App\Models\Coach;
use App\Models\User;
use App\Repositories\Contracts\CoachRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentCoachRepository implements CoachRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Coach>
     */
    public function paginateForTenant(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        [$column, $direction] = $this->parseSort($sort);

        return Coach::query()
            ->where('tenant_id', $user->tenant_id)
            ->with(['user:id,tenant_id,name,email,phone,role'])
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findByTenant(User $user, string $id): ?Coach
    {
        return Coach::query()
            ->where('tenant_id', $user->tenant_id)
            ->with(['user:id,tenant_id,name,email,phone,role'])
            ->whereKey($id)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Coach
    {
        return Coach::query()
            ->create($attributes)
            ->load(['user:id,tenant_id,name,email,phone,role']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Coach $coach, array $attributes): Coach
    {
        $coach->update($attributes);

        return $coach->refresh()->load(['user:id,tenant_id,name,email,phone,role']);
    }

    /**
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    private function parseSort(string $sort): array
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['created_at', 'name', 'join_date', 'specialization'], true)) {
            $column = 'created_at';
            $direction = 'desc';
        }

        return [$column, $direction];
    }
}
