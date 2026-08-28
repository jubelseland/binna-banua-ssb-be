<?php

namespace App\Repositories\Eloquent;

use App\Models\AgeGroup;
use App\Models\User;
use App\Repositories\Contracts\AgeGroupRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentAgeGroupRepository implements AgeGroupRepositoryInterface
{
    /** @return LengthAwarePaginator<int, AgeGroup> */
    public function paginateForTenant(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator
    {
        $query = AgeGroup::query()->where('age_groups.tenant_id', $user->tenant_id);

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        if (isset($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($builder) use ($search): void {
                $builder->where('code', 'like', $search)->orWhere('name', 'like', $search);
            });
        }

        [$column, $direction] = $this->parseSort($sort);

        return $query->orderBy($column, $direction)->paginate($perPage)->withQueryString();
    }

    public function findByTenant(User $user, string $id): ?AgeGroup
    {
        return AgeGroup::query()
            ->where('age_groups.tenant_id', $user->tenant_id)
            ->whereKey($id)
            ->first();
    }

    public function activeForTenant(string $tenantId): Collection
    {
        return AgeGroup::query()
            ->withoutGlobalScopes()
            ->where('age_groups.tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    private function parseSort(string $sort): array
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['code', 'name', 'created_at'], true)) {
            $column = 'code';
            $direction = 'asc';
        }

        return [$column, $direction];
    }
}
