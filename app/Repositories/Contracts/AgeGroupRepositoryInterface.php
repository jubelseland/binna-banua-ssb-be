<?php

namespace App\Repositories\Contracts;

use App\Models\AgeGroup;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface AgeGroupRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, AgeGroup>
     */
    public function paginateForTenant(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    public function findByTenant(User $user, string $id): ?AgeGroup;

    /** @return Collection<int, AgeGroup> */
    public function activeForTenant(string $tenantId): Collection;
}
