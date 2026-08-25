<?php

namespace App\Repositories\Contracts;

use App\Models\Coach;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CoachRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Coach>
     */
    public function paginateForTenant(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    public function findByTenant(User $user, string $id): ?Coach;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Coach;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Coach $coach, array $attributes): Coach;
}
