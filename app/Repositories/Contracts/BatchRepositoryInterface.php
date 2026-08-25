<?php

namespace App\Repositories\Contracts;

use App\Models\Batch;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BatchRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Batch>
     */
    public function paginateForTenant(User $user, array $filters, int $perPage, string $sort): LengthAwarePaginator;

    public function findByTenant(User $user, string $id): ?Batch;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Batch;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Batch $batch, array $attributes): Batch;
}
