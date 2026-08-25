<?php

namespace App\Repositories\Eloquent;

use App\Models\Batch;
use App\Models\User;
use App\Repositories\Contracts\BatchRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentBatchRepository implements BatchRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Batch>
     */
    public function paginateForTenant(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        $query = Batch::query()
            ->where('tenant_id', $user->tenant_id)
            ->with(['coach:id,tenant_id,name']);

        if (isset($filters['age_category'])) {
            $query->where('age_category', $filters['age_category']);
        }

        [$column, $direction] = $this->parseSort($sort);

        return $query
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findByTenant(User $user, string $id): ?Batch
    {
        return Batch::query()
            ->where('tenant_id', $user->tenant_id)
            ->with(['coach:id,tenant_id,name'])
            ->whereKey($id)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Batch
    {
        return Batch::query()
            ->create($attributes)
            ->load(['coach:id,tenant_id,name']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Batch $batch, array $attributes): Batch
    {
        $batch->update($attributes);

        return $batch->refresh()->load(['coach:id,tenant_id,name']);
    }

    /**
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    private function parseSort(string $sort): array
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['created_at', 'name', 'age_category'], true)) {
            $column = 'created_at';
            $direction = 'desc';
        }

        return [$column, $direction];
    }
}
